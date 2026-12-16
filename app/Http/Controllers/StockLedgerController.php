<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Models\Item;
use App\Models\StockLedger;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockLedgerController extends Controller
{
    use LogsAudit;

    /**
     * Display the append-only chronological stock ledger across items and warehouses.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $itemFilter = trim((string) $request->query('item_id', ''));
        $warehouseFilter = trim((string) $request->query('warehouse_id', ''));
        $typeFilter = trim((string) $request->query('type', ''));

        $query = StockLedger::query()
            ->with(['item.unit', 'warehouse', 'location', 'creator']);

        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where('document_number', $like, '%'.$search.'%');
        }

        if ($itemFilter !== '') {
            $query->where('item_id', (int) $itemFilter);
        }

        if ($warehouseFilter !== '') {
            $query->where('warehouse_id', (int) $warehouseFilter);
        }

        if ($typeFilter !== '') {
            $query->where('type', $typeFilter);
        }

        $ledgers = $query->latest('created_at')->latest('id')->paginate(20)->withQueryString();

        return view('stock_ledgers.index', [
            'ledgers' => $ledgers,
            'items' => Item::query()->orderBy('name')->get(['id', 'sku_code', 'name']),
            'warehouses' => Warehouse::query()->orderBy('name')->get(['id', 'code', 'name']),
            'search' => $search,
            'itemFilter' => $itemFilter,
            'warehouseFilter' => $warehouseFilter,
            'typeFilter' => $typeFilter,
            'totalCount' => StockLedger::query()->count(),
        ]);
    }
}
