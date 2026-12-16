<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Transactions\StoreStockOpnameRequest;
use App\Http\Requests\Transactions\UpdateStockOpnameRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\Notification;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\InventoryStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockOpnameController extends Controller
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

        $query = StockOpname::query()
            ->with(['warehouse', 'location', 'category', 'creator', 'approver'])
            ->withCount('items');

        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where('document_number', $like, '%'.$search.'%');
        }

        if ($warehouseFilter !== '') {
            $query->where('warehouse_id', (int) $warehouseFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $opnames = $query->latest('opname_date')->latest('id')->paginate(12)->withQueryString();

        return view('stock_opnames.index', [
            'opnames' => $opnames,
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'search' => $search,
            'warehouseFilter' => $warehouseFilter,
            'statusFilter' => $statusFilter,
            'totalCount' => StockOpname::query()->count(),
        ]);
    }

    public function create(): View
    {
        return view('stock_opnames.create', [
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('code')->get(['id', 'warehouse_id', 'code', 'rack_zone']),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreStockOpnameRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $opname = DB::transaction(function () use ($validated, $request): StockOpname {
            $docNumber = $this->documentNumbers->generate(
                'opname_number_format',
                'OPN/{YYYY}{MM}/{SEQ}',
                'stock_opnames',
                $validated['opname_date']
            );

            $warehouseId = (int) $validated['warehouse_id'];
            $locationId = ! empty($validated['location_id']) ? (int) $validated['location_id'] : null;
            $categoryId = ! empty($validated['category_id']) ? (int) $validated['category_id'] : null;

            $created = StockOpname::query()->create([
                'document_number' => $docNumber,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId,
                'category_id' => $categoryId,
                'opname_date' => $validated['opname_date'],
                'status' => StockOpname::STATUS_DRAFT,
                'notes' => $this->nullableString($validated, 'notes'),
                'created_by' => $request->user()->id,
            ]);

            // Freeze system stock snapshot for matching warehouse/location/category.
            $stockQuery = ItemStock::query()
                ->where('warehouse_id', $warehouseId)
                ->whereHas('item', function ($q) use ($categoryId): void {
                    $q->where('is_active', true);
                    if ($categoryId !== null) {
                        $q->where('category_id', $categoryId);
                    }
                });

            if ($locationId !== null) {
                $stockQuery->where('location_id', $locationId);
            }

            $stocks = $stockQuery->lockForUpdate()->get();

            foreach ($stocks as $stock) {
                $created->items()->create([
                    'item_id' => $stock->item_id,
                    'location_id' => $stock->location_id,
                    'system_qty' => $stock->quantity,
                    'physical_qty' => $stock->quantity,
                    'difference_qty' => 0,
                    'reason' => null,
                ]);
            }

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'stock_opnames', $created->id, null, [
                'document_number' => $created->document_number,
                'warehouse_id' => $created->warehouse_id,
                'location_id' => $created->location_id,
                'category_id' => $created->category_id,
                'snapshot_rows' => $stocks->count(),
            ]);

            return $created;
        });

        return redirect()
            ->route('stock-opnames.show', $opname)
            ->with('success', "Sesi Stock Opname {$opname->document_number} berhasil dibuat dengan snapshot stok sistem.");
    }

    public function show(StockOpname $stockOpname): View
    {
        $stockOpname->load([
            'warehouse',
            'location',
            'category',
            'creator',
            'approver',
            'items.item.unit',
            'items.location',
            'stockLedgers.item.unit',
            'stockLedgers.location',
        ]);

        $warehouseLocations = Location::query()
            ->where('warehouse_id', $stockOpname->warehouse_id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $activeItems = Item::query()
            ->with('unit')
            ->where('is_active', true)
            ->when($stockOpname->category_id, fn ($q) => $q->where('category_id', $stockOpname->category_id))
            ->orderBy('name')
            ->get();

        return view('stock_opnames.show', [
            'opname' => $stockOpname,
            'warehouseLocations' => $warehouseLocations,
            'activeItems' => $activeItems,
        ]);
    }

    public function update(UpdateStockOpnameRequest $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status !== StockOpname::STATUS_DRAFT) {
            return redirect()
                ->route('stock-opnames.show', $stockOpname)
                ->with('error', 'Hanya sesi stock opname berstatus draft yang dapat diperbarui.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $stockOpname, $request): void {
            /** @var StockOpname $locked */
            $locked = StockOpname::query()->whereKey($stockOpname->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StockOpname::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Sesi opname tidak lagi berstatus draft.',
                ]);
            }

            foreach ($validated['items'] ?? [] as $lineId => $payload) {
                /** @var StockOpnameItem|null $line */
                $line = $locked->items()->whereKey((int) $lineId)->first();
                if (! $line) {
                    continue;
                }

                $physical = isset($payload['physical_qty']) && $payload['physical_qty'] !== ''
                    ? round((float) $payload['physical_qty'], 2)
                    : null;

                $diff = $physical !== null
                    ? round($physical - (float) $line->system_qty, 2)
                    : null;

                $line->update([
                    'physical_qty' => $physical,
                    'difference_qty' => $diff,
                    'reason' => $this->nullableString($payload, 'reason'),
                ]);
            }

            if (! empty($validated['add_item_id']) && ! empty($validated['add_location_id'])) {
                $addItemId = (int) $validated['add_item_id'];
                $addLocationId = (int) $validated['add_location_id'];

                $alreadyExists = $locked->items()
                    ->where('item_id', $addItemId)
                    ->where('location_id', $addLocationId)
                    ->exists();

                if ($alreadyExists) {
                    throw ValidationException::withMessages([
                        'add_item_id' => 'Kombinasi barang dan lokasi tersebut sudah ada dalam daftar opname ini.',
                    ]);
                }

                $systemQty = (float) (ItemStock::query()
                    ->where('item_id', $addItemId)
                    ->where('location_id', $addLocationId)
                    ->value('quantity') ?? 0);

                $locked->items()->create([
                    'item_id' => $addItemId,
                    'location_id' => $addLocationId,
                    'system_qty' => $systemQty,
                    'physical_qty' => $systemQty,
                    'difference_qty' => 0,
                    'reason' => null,
                ]);
            }

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'stock_opnames', $locked->id, null, [
                'document_number' => $locked->document_number,
                'updated_lines' => count($validated['items'] ?? []),
            ]);
        });

        return redirect()
            ->route('stock-opnames.show', $stockOpname)
            ->with('success', "Hasil hitung fisik Stock Opname {$stockOpname->document_number} berhasil disimpan.");
    }

    public function submit(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        DB::transaction(function () use ($stockOpname, $request): void {
            /** @var StockOpname $locked */
            $locked = StockOpname::query()->whereKey($stockOpname->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StockOpname::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya sesi stock opname berstatus draft yang dapat diajukan.',
                ]);
            }

            $lines = $locked->items()->with('item', 'location')->get();
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Sesi stock opname harus memiliki minimal satu baris barang sebelum diajukan.',
                ]);
            }

            foreach ($lines as $line) {
                if ($line->physical_qty === null) {
                    throw ValidationException::withMessages([
                        'items' => sprintf(
                            'Stok fisik untuk %s (%s) belum diisi.',
                            $line->item?->name ?? ('Item #'.$line->item_id),
                            $line->location?->code ?? '-'
                        ),
                    ]);
                }

                if ((float) $line->difference_qty !== 0.0 && trim((string) $line->reason) === '') {
                    throw ValidationException::withMessages([
                        'items' => sprintf(
                            'Alasan selisih wajib diisi untuk %s di lokasi %s.',
                            $line->item?->name ?? ('Item #'.$line->item_id),
                            $line->location?->code ?? '-'
                        ),
                    ]);
                }
            }

            $locked->update(['status' => StockOpname::STATUS_SUBMITTED]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'stock_opnames', $locked->id, [
                'status' => StockOpname::STATUS_DRAFT,
            ], [
                'status' => StockOpname::STATUS_SUBMITTED,
                'document_number' => $locked->document_number,
            ]);

            $approvers = User::query()->where('is_active', true)->role(['Super Admin', 'Manajer'])->pluck('id');
            foreach ($approvers as $approverId) {
                if ($approverId === $request->user()->id) {
                    continue;
                }
                Notification::query()->create([
                    'user_id' => $approverId,
                    'type' => 'stock_opname_submitted',
                    'title' => 'Stock Opname Menunggu Persetujuan',
                    'message' => "Sesi stock opname {$locked->document_number} telah diajukan untuk ditinjau dan disetujui.",
                    'data' => [
                        'stock_opname_id' => $locked->id,
                        'document_number' => $locked->document_number,
                    ],
                ]);
            }
        });

        return redirect()
            ->route('stock-opnames.show', $stockOpname)
            ->with('success', "Sesi Stock Opname {$stockOpname->document_number} berhasil diajukan ke Manajer untuk persetujuan.");
    }

    public function approve(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        $approved = $this->stockService->approveStockOpname($stockOpname, $request->user()->id, $request);

        return redirect()
            ->route('stock-opnames.show', $approved)
            ->with('success', "Stock Opname {$approved->document_number} disetujui. Penyesuaian stok telah dicatat ke Kartu Stok.");
    }

    public function destroy(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status !== StockOpname::STATUS_DRAFT) {
            return redirect()
                ->route('stock-opnames.show', $stockOpname)
                ->with('error', 'Hanya sesi stock opname berstatus draft yang dapat dihapus.');
        }

        DB::transaction(function () use ($stockOpname, $request): void {
            $oldValues = [
                'document_number' => $stockOpname->document_number,
                'status' => $stockOpname->status,
            ];

            $stockOpname->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'stock_opnames', $stockOpname->id, $oldValues);
        });

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', "Draft Stock Opname {$stockOpname->document_number} berhasil dihapus.");
    }
}
