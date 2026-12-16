<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\Notification;
use App\Models\OutboundItem;
use App\Models\OutboundTransaction;
use App\Models\StockLedger;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryStockService
{
    public function __construct(
        private readonly DocumentNumberService $documentNumbers
    ) {}

    public function allowNegativeStock(): bool
    {
        return AppSetting::getValue('allow_negative_stock', '0') === '1';
    }

    /**
     * Atomically lock (or create) an ItemStock row, apply delta, prevent negative stock, and record StockLedger.
     */
    public function adjustStock(
        int $itemId,
        int $warehouseId,
        int $locationId,
        float $delta,
        string $ledgerType,
        string $documentNumber,
        string $referenceType,
        int $referenceId,
        int $userId
    ): ItemStock {
        $location = Location::query()
            ->whereKey($locationId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (! $location) {
            throw ValidationException::withMessages([
                'location_id' => 'Lokasi penyimpanan tidak sesuai dengan gudang yang dipilih.',
            ]);
        }

        $item = Item::query()->whereKey($itemId)->firstOrFail();

        $stock = ItemStock::query()
            ->where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->lockForUpdate()
            ->first();

        $currentQty = $stock ? (float) $stock->quantity : 0.0;
        $newQty = round($currentQty + $delta, 2);

        if ($delta < 0 && ! $this->allowNegativeStock() && $newQty < 0) {
            throw ValidationException::withMessages([
                'stock' => sprintf(
                    'Stok %s (%s) di lokasi %s tidak mencukupi. Tersedia: %s, dibutuhkan: %s.',
                    $item->name,
                    $item->sku_code,
                    $location->code,
                    number_format($currentQty, 2, ',', '.'),
                    number_format(abs($delta), 2, ',', '.')
                ),
            ]);
        }

        if (! $stock) {
            $stock = ItemStock::query()->create([
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId,
                'quantity' => $newQty,
            ]);
        } else {
            $stock->forceFill([
                'warehouse_id' => $warehouseId,
                'quantity' => $newQty,
            ])->save();
        }

        StockLedger::query()->create([
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'document_number' => $documentNumber,
            'type' => $ledgerType,
            'qty_in' => $delta > 0 ? round($delta, 2) : 0,
            'qty_out' => $delta < 0 ? round(abs($delta), 2) : 0,
            'balance_after' => $newQty,
            'created_by' => $userId,
            'created_at' => now(),
        ]);

        if ($delta < 0) {
            $this->checkAndNotifyLowStock($item);
        }

        return $stock;
    }

    /**
     * Finalize a draft inbound transaction and increment location stock inside a DB transaction.
     */
    public function finalizeInbound(InboundTransaction $inbound, int $userId, ?Request $request = null): InboundTransaction
    {
        return DB::transaction(function () use ($inbound, $userId, $request): InboundTransaction {
            /** @var InboundTransaction $locked */
            $locked = InboundTransaction::query()->whereKey($inbound->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== InboundTransaction::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya dokumen barang masuk berstatus draft yang dapat difinalisasi.',
                ]);
            }

            $lines = $locked->items()
                ->orderBy('item_id')
                ->orderBy('location_id')
                ->lockForUpdate()
                ->get();

            if ($lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Dokumen barang masuk harus memiliki minimal satu baris barang.',
                ]);
            }

            foreach ($lines as $line) {
                $this->adjustStock(
                    $line->item_id,
                    $locked->warehouse_id,
                    $line->location_id,
                    (float) $line->quantity,
                    StockLedger::TYPE_IN,
                    $locked->document_number,
                    InboundTransaction::class,
                    $locked->id,
                    $userId
                );
            }

            $locked->update(['status' => InboundTransaction::STATUS_FINAL]);

            $this->writeAudit($userId, AuditLog::ACTION_UPDATE, 'inbound_transactions', $locked->id, [
                'status' => InboundTransaction::STATUS_DRAFT,
            ], [
                'status' => InboundTransaction::STATUS_FINAL,
                'document_number' => $locked->document_number,
            ], $request);

            return $locked->fresh(['items', 'supplier', 'warehouse']);
        });
    }

    /**
     * Reverse a finalized inbound transaction by creating a reversal document and deducting stock.
     */
    public function reverseInbound(InboundTransaction $inbound, int $userId, ?Request $request = null): InboundTransaction
    {
        return DB::transaction(function () use ($inbound, $userId, $request): InboundTransaction {
            /** @var InboundTransaction $locked */
            $locked = InboundTransaction::query()->whereKey($inbound->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== InboundTransaction::STATUS_FINAL) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya dokumen barang masuk berstatus final yang dapat dibatalkan melalui transaksi pembalik.',
                ]);
            }

            $lines = $locked->items()
                ->orderBy('item_id')
                ->orderBy('location_id')
                ->lockForUpdate()
                ->get();

            $reversalNumber = $this->documentNumbers->generate(
                'inbound_number_format',
                'IN/{YYYY}{MM}/{SEQ}',
                'inbound_transactions',
                now('Asia/Jakarta')
            );
            $reversalNumber = 'REV-'.$reversalNumber;

            $reversal = InboundTransaction::query()->create([
                'document_number' => $reversalNumber,
                'date' => now('Asia/Jakarta')->toDateString(),
                'supplier_id' => $locked->supplier_id,
                'warehouse_id' => $locked->warehouse_id,
                'reference_no' => $locked->document_number,
                'status' => InboundTransaction::STATUS_REVERSED,
                'reversed_from_id' => $locked->id,
                'notes' => 'Transaksi pembalik untuk '.$locked->document_number,
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $reversal->items()->create([
                    'item_id' => $line->item_id,
                    'location_id' => $line->location_id,
                    'quantity' => $line->quantity,
                    'notes' => $line->notes,
                ]);

                $this->adjustStock(
                    $line->item_id,
                    $locked->warehouse_id,
                    $line->location_id,
                    -1 * (float) $line->quantity,
                    StockLedger::TYPE_OUT,
                    $reversal->document_number,
                    InboundTransaction::class,
                    $reversal->id,
                    $userId
                );
            }

            $locked->update(['status' => InboundTransaction::STATUS_REVERSED]);

            $this->writeAudit($userId, AuditLog::ACTION_REVERSE, 'inbound_transactions', $locked->id, [
                'status' => InboundTransaction::STATUS_FINAL,
            ], [
                'status' => InboundTransaction::STATUS_REVERSED,
                'reversal_document_number' => $reversal->document_number,
            ], $request);

            return $reversal;
        });
    }

    /**
     * Process physical outbound issue (supports partial and full fulfillment) with row locking.
     *
     * @param  array<int, array{location_id: int, issue_qty: float}>  $fulfillmentsByLineId
     */
    public function processOutbound(
        OutboundTransaction $outbound,
        array $fulfillmentsByLineId,
        int $userId,
        ?Request $request = null
    ): OutboundTransaction {
        return DB::transaction(function () use ($outbound, $fulfillmentsByLineId, $userId, $request): OutboundTransaction {
            /** @var OutboundTransaction $locked */
            $locked = OutboundTransaction::query()->whereKey($outbound->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [OutboundTransaction::STATUS_APPROVED, OutboundTransaction::STATUS_PARTIAL], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengeluaran barang hanya dapat diproses pada dokumen berstatus disetujui atau parsial.',
                ]);
            }

            $oldStatus = $locked->status;

            /** @var \Illuminate\Database\Eloquent\Collection<int, OutboundItem> $lines */
            $lines = $locked->items()
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $issuedAny = false;

            foreach ($lines as $line) {
                $payload = $fulfillmentsByLineId[$line->id] ?? null;
                if (! $payload) {
                    continue;
                }

                $issueQty = round((float) ($payload['issue_qty'] ?? 0), 2);
                if ($issueQty <= 0) {
                    continue;
                }

                $remaining = round((float) $line->requested_qty - (float) $line->fulfilled_qty, 2);
                if ($issueQty > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => sprintf(
                            'Jumlah pengeluaran untuk %s melebihi sisa permintaan (%s).',
                            $line->item?->name ?? ('Item #'.$line->item_id),
                            number_format($remaining, 2, ',', '.')
                        ),
                    ]);
                }

                $locationId = (int) ($payload['location_id'] ?? $line->location_id);
                if ($locationId <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Lokasi pengambilan stok wajib dipilih untuk setiap barang yang dikeluarkan.',
                    ]);
                }

                $this->adjustStock(
                    $line->item_id,
                    $locked->warehouse_id,
                    $locationId,
                    -1 * $issueQty,
                    StockLedger::TYPE_OUT,
                    $locked->document_number,
                    OutboundTransaction::class,
                    $locked->id,
                    $userId
                );

                $line->update([
                    'location_id' => $locationId,
                    'fulfilled_qty' => round((float) $line->fulfilled_qty + $issueQty, 2),
                ]);

                $issuedAny = true;
            }

            if (! $issuedAny) {
                throw ValidationException::withMessages([
                    'items' => 'Masukkan minimal satu jumlah pengeluaran barang lebih besar dari 0.',
                ]);
            }

            $refreshedLines = $locked->items()->get();
            $allCompleted = $refreshedLines->every(
                fn (OutboundItem $row): bool => (float) $row->fulfilled_qty >= (float) $row->requested_qty
            );

            $newStatus = $allCompleted ? OutboundTransaction::STATUS_COMPLETED : OutboundTransaction::STATUS_PARTIAL;
            $locked->update(['status' => $newStatus]);

            $this->writeAudit($userId, AuditLog::ACTION_UPDATE, 'outbound_transactions', $locked->id, [
                'status' => $oldStatus,
            ], [
                'status' => $newStatus,
                'document_number' => $locked->document_number,
            ], $request);

            return $locked->fresh(['items.item', 'items.location', 'warehouse']);
        });
    }

    /**
     * Execute an atomic stock transfer across warehouses or storage locations.
     *
     * @param  array{date: string, from_warehouse_id: int, to_warehouse_id: int, notes: ?string}  $header
     * @param  array<int, array{item_id: int, from_location_id: int, to_location_id: int, quantity: float, notes?: ?string}>  $lines
     */
    public function executeTransfer(array $header, array $lines, int $userId, ?Request $request = null): StockTransfer
    {
        return DB::transaction(function () use ($header, $lines, $userId, $request): StockTransfer {
            $docNumber = $this->documentNumbers->generate(
                'transfer_number_format',
                'TRF/{YYYY}{MM}/{SEQ}',
                'stock_transfers',
                $header['date']
            );

            $transfer = StockTransfer::query()->create([
                'document_number' => $docNumber,
                'date' => $header['date'],
                'from_warehouse_id' => $header['from_warehouse_id'],
                'to_warehouse_id' => $header['to_warehouse_id'],
                'notes' => $header['notes'] ?? null,
                'created_by' => $userId,
            ]);

            usort($lines, fn (array $a, array $b): int => [$a['item_id'], $a['from_location_id'], $a['to_location_id']]
                <=> [$b['item_id'], $b['from_location_id'], $b['to_location_id']]);

            foreach ($lines as $line) {
                $fromLocId = (int) $line['from_location_id'];
                $toLocId = (int) $line['to_location_id'];

                if ($fromLocId === $toLocId) {
                    throw ValidationException::withMessages([
                        'items' => 'Lokasi asal dan lokasi tujuan transfer tidak boleh sama.',
                    ]);
                }

                $qty = round((float) $line['quantity'], 2);

                $transfer->items()->create([
                    'item_id' => (int) $line['item_id'],
                    'from_location_id' => $fromLocId,
                    'to_location_id' => $toLocId,
                    'quantity' => $qty,
                    'notes' => $line['notes'] ?? null,
                ]);

                // Lock locations in ascending ID order to avoid deadlocks on concurrent bidirectional transfers.
                $firstLoc = min($fromLocId, $toLocId);
                $secondLoc = max($fromLocId, $toLocId);
                Location::query()->whereKey($firstLoc)->lockForUpdate()->first();
                Location::query()->whereKey($secondLoc)->lockForUpdate()->first();

                $this->adjustStock(
                    (int) $line['item_id'],
                    $header['from_warehouse_id'],
                    $fromLocId,
                    -1 * $qty,
                    StockLedger::TYPE_TRANSFER,
                    $transfer->document_number,
                    StockTransfer::class,
                    $transfer->id,
                    $userId
                );

                $this->adjustStock(
                    (int) $line['item_id'],
                    $header['to_warehouse_id'],
                    $toLocId,
                    $qty,
                    StockLedger::TYPE_TRANSFER,
                    $transfer->document_number,
                    StockTransfer::class,
                    $transfer->id,
                    $userId
                );
            }

            $this->writeAudit($userId, AuditLog::ACTION_CREATE, 'stock_transfers', $transfer->id, null, [
                'document_number' => $transfer->document_number,
                'from_warehouse_id' => $transfer->from_warehouse_id,
                'to_warehouse_id' => $transfer->to_warehouse_id,
                'lines_count' => count($lines),
            ], $request);

            return $transfer->fresh(['items.item', 'fromWarehouse', 'toWarehouse']);
        });
    }

    /**
     * Approve a submitted Stock Opname session and apply stock adjustments atomically.
     */
    public function approveStockOpname(StockOpname $opname, int $approverId, ?Request $request = null): StockOpname
    {
        return DB::transaction(function () use ($opname, $approverId, $request): StockOpname {
            /** @var StockOpname $locked */
            $locked = StockOpname::query()->whereKey($opname->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StockOpname::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya sesi stock opname berstatus diajukan (submitted) yang dapat disetujui.',
                ]);
            }

            $lines = $locked->items()
                ->orderBy('item_id')
                ->orderBy('location_id')
                ->lockForUpdate()
                ->get();

            foreach ($lines as $line) {
                if ($line->physical_qty === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Semua baris opname harus memiliki angka stok fisik sebelum disetujui.',
                    ]);
                }

                $diff = round((float) $line->difference_qty, 2);
                if ($diff === 0.0) {
                    continue;
                }

                $this->adjustStock(
                    $line->item_id,
                    $locked->warehouse_id,
                    $line->location_id,
                    $diff,
                    StockLedger::TYPE_ADJUSTMENT,
                    $locked->document_number,
                    StockOpname::class,
                    $locked->id,
                    $approverId
                );
            }

            $locked->update([
                'status' => StockOpname::STATUS_APPROVED,
                'approved_by' => $approverId,
                'approved_at' => now(),
            ]);

            $this->writeAudit($approverId, AuditLog::ACTION_APPROVE, 'stock_opnames', $locked->id, [
                'status' => StockOpname::STATUS_SUBMITTED,
            ], [
                'status' => StockOpname::STATUS_APPROVED,
                'document_number' => $locked->document_number,
            ], $request);

            if ($locked->created_by !== $approverId) {
                Notification::query()->create([
                    'user_id' => $locked->created_by,
                    'type' => 'stock_opname_approved',
                    'title' => 'Stock Opname Disetujui',
                    'message' => "Sesi stock opname {$locked->document_number} telah disetujui dan saldo stok telah disesuaikan.",
                    'data' => [
                        'stock_opname_id' => $locked->id,
                        'document_number' => $locked->document_number,
                    ],
                ]);
            }

            return $locked->fresh(['items.item', 'warehouse']);
        });
    }

    /**
     * Send at most one low-stock notification per item per day when total stock <= min_stock (PRD 2D #6).
     */
    private function checkAndNotifyLowStock(Item $item): void
    {
        if (! $item->is_active) {
            return;
        }

        $totalStock = (float) ItemStock::query()->where('item_id', $item->id)->sum('quantity');
        if ($totalStock > (float) $item->min_stock) {
            return;
        }

        $alreadySentToday = Notification::query()
            ->where('type', 'low_stock')
            ->whereDate('created_at', now('Asia/Jakarta')->toDateString())
            ->get()
            ->contains(fn (Notification $n): bool => (int) ($n->data['item_id'] ?? 0) === $item->id);

        if ($alreadySentToday) {
            return;
        }

        $recipients = User::query()
            ->where('is_active', true)
            ->role(['Super Admin', 'Manajer', 'Staf Gudang'])
            ->pluck('id');

        foreach ($recipients as $recipientId) {
            Notification::query()->create([
                'user_id' => $recipientId,
                'type' => 'low_stock',
                'title' => 'Peringatan Stok Minimum',
                'message' => sprintf(
                    'Stok %s (%s) tersisa %s, di bawah atau sama dengan batas minimum (%s).',
                    $item->name,
                    $item->sku_code,
                    number_format($totalStock, 2, ',', '.'),
                    number_format((float) $item->min_stock, 2, ',', '.')
                ),
                'data' => [
                    'item_id' => $item->id,
                    'sku_code' => $item->sku_code,
                    'total_stock' => $totalStock,
                    'min_stock' => (float) $item->min_stock,
                ],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function writeAudit(
        int $userId,
        string $action,
        string $module,
        int $recordId,
        ?array $oldValues,
        ?array $newValues,
        ?Request $request
    ): void {
        AuditLog::query()->create([
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'record_id' => $recordId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
