<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Transactions\StoreInboundRequest;
use App\Http\Requests\Transactions\UpdateInboundRequest;
use App\Models\AuditLog;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\InventoryStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InboundTransactionController extends Controller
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
        $supplierFilter = trim((string) $request->query('supplier_id', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = InboundTransaction::query()
            ->with(['supplier', 'warehouse', 'creator'])
            ->withCount('items');

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('document_number', $like, $term)
                    ->orWhere('reference_no', $like, $term);
            });
        }

        if ($warehouseFilter !== '') {
            $query->where('warehouse_id', (int) $warehouseFilter);
        }

        if ($supplierFilter !== '') {
            $query->where('supplier_id', (int) $supplierFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $transactions = $query->latest('date')->latest('id')->paginate(12)->withQueryString();

        return view('inbound.index', [
            'transactions' => $transactions,
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'search' => $search,
            'warehouseFilter' => $warehouseFilter,
            'supplierFilter' => $supplierFilter,
            'statusFilter' => $statusFilter,
            'totalCount' => InboundTransaction::query()->count(),
        ]);
    }

    public function create(): View
    {
        return view('inbound.create', [
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('code')->get(['id', 'warehouse_id', 'code', 'rack_zone', 'bin_position']),
            'items' => Item::query()->with('unit')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreInboundRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $action = $validated['action'] ?? 'draft';

        $inbound = DB::transaction(function () use ($validated, $request): InboundTransaction {
            $documentNumber = $this->documentNumbers->generate(
                'inbound_number_format',
                'IN/{YYYY}{MM}/{SEQ}',
                'inbound_transactions',
                $validated['date']
            );

            $created = InboundTransaction::query()->create([
                'document_number' => $documentNumber,
                'date' => $validated['date'],
                'supplier_id' => (int) $validated['supplier_id'],
                'warehouse_id' => (int) $validated['warehouse_id'],
                'reference_no' => $this->nullableString($validated, 'reference_no'),
                'status' => InboundTransaction::STATUS_DRAFT,
                'notes' => $this->nullableString($validated, 'notes'),
                'created_by' => $request->user()->id,
            ]);

            foreach ($validated['items'] as $line) {
                $created->items()->create([
                    'item_id' => (int) $line['item_id'],
                    'location_id' => (int) $line['location_id'],
                    'quantity' => $line['quantity'],
                    'notes' => $this->nullableString($line, 'notes'),
                ]);
            }

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'inbound_transactions', $created->id, null, [
                'document_number' => $created->document_number,
                'status' => $created->status,
                'items_count' => count($validated['items']),
            ]);

            return $created;
        });

        if ($action === 'final' && $request->user()->can('inbound.finalize')) {
            $this->stockService->finalizeInbound($inbound, $request->user()->id, $request);

            return redirect()
                ->route('inbound.show', $inbound)
                ->with('success', "Dokumen barang masuk {$inbound->document_number} berhasil dibuat dan difinalisasi. Stok telah bertambah.");
        }

        return redirect()
            ->route('inbound.show', $inbound)
            ->with('success', "Dokumen barang masuk {$inbound->document_number} berhasil disimpan sebagai draft.");
    }

    public function show(InboundTransaction $inbound): View
    {
        $inbound->load([
            'supplier',
            'warehouse',
            'creator',
            'reversedFrom',
            'reversals',
            'items.item.unit',
            'items.location',
            'stockLedgers.item.unit',
            'stockLedgers.location',
        ]);

        return view('inbound.show', [
            'inbound' => $inbound,
        ]);
    }

    public function edit(InboundTransaction $inbound): View|RedirectResponse
    {
        if ($inbound->status !== InboundTransaction::STATUS_DRAFT) {
            return redirect()
                ->route('inbound.show', $inbound)
                ->with('error', 'Dokumen yang sudah final atau dibatalkan tidak dapat diubah.');
        }

        $inbound->load('items');

        return view('inbound.edit', [
            'inbound' => $inbound,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('code')->get(['id', 'warehouse_id', 'code', 'rack_zone', 'bin_position']),
            'items' => Item::query()->with('unit')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateInboundRequest $request, InboundTransaction $inbound): RedirectResponse
    {
        if ($inbound->status !== InboundTransaction::STATUS_DRAFT) {
            return redirect()
                ->route('inbound.show', $inbound)
                ->with('error', 'Dokumen yang sudah final atau dibatalkan tidak dapat diubah.');
        }

        $validated = $request->validated();
        $action = $validated['action'] ?? 'draft';

        DB::transaction(function () use ($validated, $inbound, $request): void {
            $oldValues = [
                'date' => $inbound->date?->toDateString(),
                'supplier_id' => $inbound->supplier_id,
                'warehouse_id' => $inbound->warehouse_id,
                'reference_no' => $inbound->reference_no,
            ];

            $inbound->update([
                'date' => $validated['date'],
                'supplier_id' => (int) $validated['supplier_id'],
                'warehouse_id' => (int) $validated['warehouse_id'],
                'reference_no' => $this->nullableString($validated, 'reference_no'),
                'notes' => $this->nullableString($validated, 'notes'),
            ]);

            $inbound->items()->delete();
            foreach ($validated['items'] as $line) {
                $inbound->items()->create([
                    'item_id' => (int) $line['item_id'],
                    'location_id' => (int) $line['location_id'],
                    'quantity' => $line['quantity'],
                    'notes' => $this->nullableString($line, 'notes'),
                ]);
            }

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'inbound_transactions', $inbound->id, $oldValues, [
                'date' => $validated['date'],
                'supplier_id' => (int) $validated['supplier_id'],
                'warehouse_id' => (int) $validated['warehouse_id'],
                'reference_no' => $inbound->reference_no,
                'items_count' => count($validated['items']),
            ]);
        });

        if ($action === 'final' && $request->user()->can('inbound.finalize')) {
            $this->stockService->finalizeInbound($inbound->fresh(), $request->user()->id, $request);

            return redirect()
                ->route('inbound.show', $inbound)
                ->with('success', "Dokumen barang masuk {$inbound->document_number} berhasil diperbarui dan difinalisasi.");
        }

        return redirect()
            ->route('inbound.show', $inbound)
            ->with('success', "Draft barang masuk {$inbound->document_number} berhasil diperbarui.");
    }

    public function finalize(Request $request, InboundTransaction $inbound): RedirectResponse
    {
        $this->stockService->finalizeInbound($inbound, $request->user()->id, $request);

        return redirect()
            ->route('inbound.show', $inbound)
            ->with('success', "Dokumen {$inbound->document_number} berhasil difinalisasi dan stok lokasi telah ditambahkan.");
    }

    public function reverse(Request $request, InboundTransaction $inbound): RedirectResponse
    {
        $reversal = $this->stockService->reverseInbound($inbound, $request->user()->id, $request);

        return redirect()
            ->route('inbound.show', $inbound)
            ->with('success', "Dokumen {$inbound->document_number} berhasil dibatalkan melalui transaksi pembalik {$reversal->document_number}.");
    }

    public function destroy(Request $request, InboundTransaction $inbound): RedirectResponse
    {
        if ($inbound->status !== InboundTransaction::STATUS_DRAFT) {
            return redirect()
                ->route('inbound.show', $inbound)
                ->with('error', 'Dokumen yang sudah final tidak dapat dihapus. Gunakan fitur transaksi pembalik (reversal).');
        }

        DB::transaction(function () use ($inbound, $request): void {
            $oldValues = [
                'document_number' => $inbound->document_number,
                'status' => $inbound->status,
            ];

            $inbound->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'inbound_transactions', $inbound->id, $oldValues);
        });

        return redirect()
            ->route('inbound.index')
            ->with('success', "Draft barang masuk {$inbound->document_number} berhasil dihapus.");
    }
}
