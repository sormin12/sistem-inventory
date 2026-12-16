<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Transactions\StoreStockTransferRequest;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\InventoryStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    use LogsAudit;

    public function __construct(
        private readonly InventoryStockService $stockService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $fromFilter = trim((string) $request->query('from_warehouse_id', ''));
        $toFilter = trim((string) $request->query('to_warehouse_id', ''));

        $query = StockTransfer::query()
            ->with(['fromWarehouse', 'toWarehouse', 'creator'])
            ->withCount('items');

        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where('document_number', $like, '%'.$search.'%');
        }

        if ($fromFilter !== '') {
            $query->where('from_warehouse_id', (int) $fromFilter);
        }

        if ($toFilter !== '') {
            $query->where('to_warehouse_id', (int) $toFilter);
        }

        $transfers = $query->latest('date')->latest('id')->paginate(12)->withQueryString();

        return view('transfers.index', [
            'transfers' => $transfers,
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'search' => $search,
            'fromFilter' => $fromFilter,
            'toFilter' => $toFilter,
            'totalCount' => StockTransfer::query()->count(),
        ]);
    }

    public function create(): View
    {
        $stocks = ItemStock::query()
            ->where('quantity', '>', 0)
            ->get(['item_id', 'warehouse_id', 'location_id', 'quantity']);

        return view('transfers.create', [
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('code')->get(['id', 'warehouse_id', 'code', 'rack_zone']),
            'items' => Item::query()->with('unit')->where('is_active', true)->orderBy('name')->get(),
            'stocks' => $stocks,
        ]);
    }

    public function store(StoreStockTransferRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $transfer = $this->stockService->executeTransfer(
            [
                'date' => $validated['date'],
                'from_warehouse_id' => (int) $validated['from_warehouse_id'],
                'to_warehouse_id' => (int) $validated['to_warehouse_id'],
                'notes' => $this->nullableString($validated, 'notes'),
            ],
            $validated['items'],
            $request->user()->id,
            $request
        );

        return redirect()
            ->route('transfers.show', $transfer)
            ->with('success', "Transfer stok {$transfer->document_number} berhasil diproses dan dicatat di kartu stok.");
    }

    public function show(StockTransfer $transfer): View
    {
        $transfer->load([
            'fromWarehouse',
            'toWarehouse',
            'creator',
            'items.item.unit',
            'items.fromLocation',
            'items.toLocation',
            'stockLedgers.item.unit',
            'stockLedgers.warehouse',
            'stockLedgers.location',
        ]);

        return view('transfers.show', [
            'transfer' => $transfer,
        ]);
    }
}
