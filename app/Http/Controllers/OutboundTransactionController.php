<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Transactions\ProcessOutboundRequest;
use App\Http\Requests\Transactions\RejectOutboundRequest;
use App\Http\Requests\Transactions\StoreOutboundRequest;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\Notification;
use App\Models\OutboundTransaction;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\InventoryStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OutboundTransactionController extends Controller
{
    use LogsAudit;

    public function __construct(
        private readonly DocumentNumberService $documentNumbers,
        private readonly InventoryStockService $stockService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $warehouseFilter = trim((string) $request->query('warehouse_id', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = OutboundTransaction::query()
            ->with(['warehouse', 'requester', 'approver'])
            ->withCount('items');

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('document_number', $like, $term)
                    ->orWhere('destination', $like, $term);
            });
        }

        if ($warehouseFilter !== '') {
            $query->where('warehouse_id', (int) $warehouseFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $transactions = $query->latest('date')->latest('id')->paginate(12)->withQueryString();

        return view('outbound.index', [
            'transactions' => $transactions,
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'search' => $search,
            'warehouseFilter' => $warehouseFilter,
            'statusFilter' => $statusFilter,
            'totalCount' => OutboundTransaction::query()->count(),
            'pendingCount' => OutboundTransaction::query()->where('status', OutboundTransaction::STATUS_PENDING)->count(),
        ]);
    }

    public function create(): View
    {
        $stocks = ItemStock::query()
            ->where('quantity', '>', 0)
            ->get(['item_id', 'warehouse_id', 'location_id', 'quantity']);

        return view('outbound.create', [
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('code')->get(['id', 'warehouse_id', 'code', 'rack_zone']),
            'items' => Item::query()->with('unit')->where('is_active', true)->orderBy('name')->get(),
            'stocks' => $stocks,
        ]);
    }

    public function store(StoreOutboundRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $outbound = DB::transaction(function () use ($validated, $request): OutboundTransaction {
            $docNumber = $this->documentNumbers->generate(
                'outbound_number_format',
                'OUT/{YYYY}{MM}/{SEQ}',
                'outbound_transactions',
                $validated['date']
            );

            $created = OutboundTransaction::query()->create([
                'document_number' => $docNumber,
                'date' => $validated['date'],
                'destination' => trim($validated['destination']),
                'warehouse_id' => (int) $validated['warehouse_id'],
                'status' => OutboundTransaction::STATUS_PENDING,
                'requested_by' => $request->user()->id,
                'notes' => $this->nullableString($validated, 'notes'),
            ]);

            foreach ($validated['items'] as $line) {
                $created->items()->create([
                    'item_id' => (int) $line['item_id'],
                    'location_id' => ! empty($line['location_id']) ? (int) $line['location_id'] : null,
                    'requested_qty' => $line['requested_qty'],
                    'fulfilled_qty' => 0,
                    'notes' => $this->nullableString($line, 'notes'),
                ]);
            }

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'outbound_transactions', $created->id, null, [
                'document_number' => $created->document_number,
                'destination' => $created->destination,
                'status' => $created->status,
                'items_count' => count($validated['items']),
            ]);

            $approvers = User::query()->where('is_active', true)->role(['Super Admin', 'Manajer'])->pluck('id');
            foreach ($approvers as $approverId) {
                if ($approverId === $request->user()->id) {
                    continue;
                }
                Notification::query()->create([
                    'user_id' => $approverId,
                    'type' => 'outbound_pending',
                    'title' => 'Permintaan Barang Keluar Baru',
                    'message' => "Dokumen {$created->document_number} tujuan {$created->destination} menunggu persetujuan.",
                    'data' => [
                        'outbound_transaction_id' => $created->id,
                        'document_number' => $created->document_number,
                    ],
                ]);
            }

            return $created;
        });

        return redirect()
            ->route('outbound.show', $outbound)
            ->with('success', "Permintaan barang keluar {$outbound->document_number} berhasil diajukan dan menunggu persetujuan Manajer.");
    }

    public function show(OutboundTransaction $outbound): View
    {
        $outbound->load([
            'warehouse',
            'requester',
            'approver',
            'items.item.unit',
            'items.location',
            'stockLedgers.item.unit',
            'stockLedgers.location',
        ]);

        $warehouseLocations = Location::query()
            ->where('warehouse_id', $outbound->warehouse_id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $itemIds = $outbound->items->pluck('item_id')->unique()->values();
        $suggestedStocks = ItemStock::query()
            ->with('location')
            ->where('warehouse_id', $outbound->warehouse_id)
            ->whereIn('item_id', $itemIds)
            ->where('quantity', '>', 0)
            ->orderByDesc('quantity')
            ->get()
            ->groupBy('item_id');

        return view('outbound.show', [
            'outbound' => $outbound,
            'warehouseLocations' => $warehouseLocations,
            'suggestedStocks' => $suggestedStocks,
        ]);
    }

    public function approve(Request $request, OutboundTransaction $outbound): RedirectResponse
    {
        DB::transaction(function () use ($outbound, $request): void {
            /** @var OutboundTransaction $locked */
            $locked = OutboundTransaction::query()->whereKey($outbound->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OutboundTransaction::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permintaan berstatus pending yang dapat disetujui.',
                ]);
            }

            $locked->update([
                'status' => OutboundTransaction::STATUS_APPROVED,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->recordAudit($request, AuditLog::ACTION_APPROVE, 'outbound_transactions', $locked->id, [
                'status' => OutboundTransaction::STATUS_PENDING,
            ], [
                'status' => OutboundTransaction::STATUS_APPROVED,
                'document_number' => $locked->document_number,
            ]);

            if ($locked->requested_by !== $request->user()->id) {
                Notification::query()->create([
                    'user_id' => $locked->requested_by,
                    'type' => 'outbound_approved',
                    'title' => 'Permintaan Barang Keluar Disetujui',
                    'message' => "Dokumen {$locked->document_number} telah disetujui dan siap diproses pengeluarannya.",
                    'data' => [
                        'outbound_transaction_id' => $locked->id,
                        'document_number' => $locked->document_number,
                    ],
                ]);
            }
        });

        return redirect()
            ->route('outbound.show', $outbound)
            ->with('success', "Permintaan barang keluar {$outbound->document_number} berhasil disetujui.");
    }

    public function reject(RejectOutboundRequest $request, OutboundTransaction $outbound): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($outbound, $validated, $request): void {
            /** @var OutboundTransaction $locked */
            $locked = OutboundTransaction::query()->whereKey($outbound->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OutboundTransaction::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permintaan berstatus pending yang dapat ditolak.',
                ]);
            }

            $locked->update([
                'status' => OutboundTransaction::STATUS_REJECTED,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejection_reason' => trim($validated['rejection_reason']),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_REJECT, 'outbound_transactions', $locked->id, [
                'status' => OutboundTransaction::STATUS_PENDING,
            ], [
                'status' => OutboundTransaction::STATUS_REJECTED,
                'rejection_reason' => $locked->rejection_reason,
            ]);

            if ($locked->requested_by !== $request->user()->id) {
                Notification::query()->create([
                    'user_id' => $locked->requested_by,
                    'type' => 'outbound_rejected',
                    'title' => 'Permintaan Barang Keluar Ditolak',
                    'message' => "Dokumen {$locked->document_number} ditolak: {$locked->rejection_reason}",
                    'data' => [
                        'outbound_transaction_id' => $locked->id,
                        'document_number' => $locked->document_number,
                    ],
                ]);
            }
        });

        return redirect()
            ->route('outbound.show', $outbound)
            ->with('success', "Permintaan barang keluar {$outbound->document_number} ditolak.");
    }

    public function process(ProcessOutboundRequest $request, OutboundTransaction $outbound): RedirectResponse
    {
        $validated = $request->validated();
        $fulfillments = [];

        foreach ($validated['items'] as $lineId => $row) {
            $fulfillments[(int) $lineId] = [
                'location_id' => (int) ($row['location_id'] ?? 0),
                'issue_qty' => (float) ($row['issue_qty'] ?? 0),
            ];
        }

        $updated = $this->stockService->processOutbound($outbound, $fulfillments, $request->user()->id, $request);

        return redirect()
            ->route('outbound.show', $updated)
            ->with('success', "Pengeluaran fisik barang untuk {$updated->document_number} berhasil diproses (status: {$updated->status}).");
    }

    public function destroy(Request $request, OutboundTransaction $outbound): RedirectResponse
    {
        if ($outbound->status !== OutboundTransaction::STATUS_PENDING) {
            return redirect()
                ->route('outbound.show', $outbound)
                ->with('error', 'Hanya permintaan berstatus pending yang dapat dibatalkan/dihapus.');
        }

        DB::transaction(function () use ($outbound, $request): void {
            $oldValues = [
                'document_number' => $outbound->document_number,
                'status' => $outbound->status,
            ];

            $outbound->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'outbound_transactions', $outbound->id, $oldValues);
        });

        return redirect()
            ->route('outbound.index')
            ->with('success', "Permintaan barang keluar {$outbound->document_number} berhasil dihapus.");
    }
}
