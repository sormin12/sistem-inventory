<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\OutboundTransaction;
use App\Models\StockLedger;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Render the operational KPI dashboard, trend charts, critical stock list, and recent ledger/audit activity.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $roleName = $user->getRoleNames()->first() ?? 'Belum Ditetapkan';

        $allowedPeriods = [7, 14, 30];
        $periodDays = (int) $request->query('period', 14);
        if (! in_array($periodDays, $allowedPeriods, true)) {
            $periodDays = 14;
        }

        $warehouseFilter = trim((string) $request->query('warehouse_id', ''));
        $selectedWarehouseId = $warehouseFilter !== '' ? (int) $warehouseFilter : null;

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);

        // Load active items with warehouse-aware stock aggregation (works on both PostgreSQL & SQLite).
        $activeItems = Item::query()
            ->with(['category', 'unit'])
            ->where('is_active', true)
            ->withSum(['stocks as stocks_sum_quantity' => function ($query) use ($selectedWarehouseId): void {
                if ($selectedWarehouseId !== null) {
                    $query->where('warehouse_id', $selectedWarehouseId);
                }
            }], 'quantity')
            ->get();

        $totalSkus = $activeItems->count();
        $totalStockUnits = 0.0;
        $totalAssetValue = 0.0;
        $totalSellingValue = 0.0;
        $inStockSkus = 0;
        $lowStockItemsAll = collect();

        foreach ($activeItems as $item) {
            $qty = round((float) ($item->stocks_sum_quantity ?? 0), 2);
            $purchasePrice = (float) $item->purchase_price;
            $sellingPrice = (float) $item->selling_price;
            $minStock = (float) $item->min_stock;

            $totalStockUnits += $qty;
            if ($qty > 0) {
                $totalAssetValue += ($qty * $purchasePrice);
                $totalSellingValue += ($qty * $sellingPrice);
                $inStockSkus++;
            }

            if ($qty <= $minStock) {
                $item->setAttribute('computed_stock', $qty);
                $item->setAttribute('shortage_qty', round($minStock - $qty, 2));
                $lowStockItemsAll->push($item);
            }
        }

        $criticalItemsTop10 = $lowStockItemsAll
            ->sortBy([
                ['computed_stock', 'asc'],
                ['shortage_qty', 'desc'],
                ['name', 'asc'],
            ])
            ->take(10)
            ->values();

        $outOfStockCount = $lowStockItemsAll->filter(fn (Item $i): bool => (float) $i->getAttribute('computed_stock') <= 0)->count();

        // Period flow & daily inbound vs outbound trend across Asia/Jakarta calendar days.
        $todayJakarta = CarbonImmutable::now('Asia/Jakarta')->endOfDay();
        $startJakarta = $todayJakarta->subDays($periodDays - 1)->startOfDay();

        $periodLedgers = StockLedger::query()
            ->when($selectedWarehouseId !== null, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
            ->whereBetween('created_at', [$startJakarta->utc(), $todayJakarta->utc()])
            ->whereIn('type', [StockLedger::TYPE_IN, StockLedger::TYPE_OUT])
            ->get(['type', 'qty_in', 'qty_out', 'created_at']);

        $dailyBuckets = [];
        for ($i = 0; $i < $periodDays; $i++) {
            $day = $startJakarta->addDays($i);
            $key = $day->toDateString();
            $dailyBuckets[$key] = [
                'label' => $day->format('d/m'),
                'in' => 0.0,
                'out' => 0.0,
            ];
        }

        $periodInTotal = 0.0;
        $periodOutTotal = 0.0;

        foreach ($periodLedgers as $ledger) {
            $dayKey = $ledger->created_at?->timezone('Asia/Jakarta')->toDateString();
            if ($dayKey === null || ! isset($dailyBuckets[$dayKey])) {
                continue;
            }

            if ($ledger->type === StockLedger::TYPE_IN) {
                $val = (float) $ledger->qty_in;
                $dailyBuckets[$dayKey]['in'] = round($dailyBuckets[$dayKey]['in'] + $val, 2);
                $periodInTotal = round($periodInTotal + $val, 2);
            } elseif ($ledger->type === StockLedger::TYPE_OUT) {
                $val = (float) $ledger->qty_out;
                $dailyBuckets[$dayKey]['out'] = round($dailyBuckets[$dayKey]['out'] + $val, 2);
                $periodOutTotal = round($periodOutTotal + $val, 2);
            }
        }

        // Stock distribution by top active categories.
        $categoryTotals = [];
        foreach ($activeItems as $item) {
            $catName = $item->category?->name ?? 'Tanpa Kategori';
            $qty = round((float) ($item->stocks_sum_quantity ?? 0), 2);
            if (! isset($categoryTotals[$catName])) {
                $categoryTotals[$catName] = 0.0;
            }
            $categoryTotals[$catName] = round($categoryTotals[$catName] + max(0, $qty), 2);
        }
        arsort($categoryTotals);
        $topCategories = array_slice($categoryTotals, 0, 8, true);

        $stats = [
            'total_skus' => $totalSkus,
            'in_stock_skus' => $inStockSkus,
            'total_stock_units' => round($totalStockUnits, 2),
            'total_asset_value' => round($totalAssetValue, 2),
            'total_selling_value' => round($totalSellingValue, 2),
            'low_stock_count' => $lowStockItemsAll->count(),
            'out_of_stock_count' => $outOfStockCount,
            'period_in_total' => $periodInTotal,
            'period_out_total' => $periodOutTotal,
            'active_users' => User::query()->where('is_active', true)->count(),
            'total_users' => User::query()->count(),
            'total_categories' => Category::query()->where('is_active', true)->count(),
            'total_warehouses' => $warehouses->count(),
            'inbound_count' => InboundTransaction::query()->count(),
            'pending_outbound_count' => OutboundTransaction::query()
                ->where('status', OutboundTransaction::STATUS_PENDING)
                ->count(),
            'opname_submitted_count' => StockOpname::query()
                ->where('status', StockOpname::STATUS_SUBMITTED)
                ->count(),
            'stock_location_rows' => ItemStock::query()
                ->when($selectedWarehouseId !== null, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
                ->where('quantity', '>', 0)
                ->count(),
        ];

        $recentLedgers = ($user->can('stocks.view') || $user->can('reports.view'))
            ? StockLedger::query()
                ->with(['item.unit', 'warehouse', 'location', 'creator'])
                ->when($selectedWarehouseId !== null, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
                ->latest('created_at')
                ->latest('id')
                ->limit(8)
                ->get()
            : collect();

        $recentUsers = $user->hasRole('Super Admin')
            ? User::query()->with('roles')->latest()->limit(5)->get()
            : collect();

        $recentAuditLogs = $user->can('audit_logs.view')
            ? AuditLog::query()->with('user')->latest('created_at')->limit(6)->get()
            : collect();

        return view('dashboard', [
            'user' => $user,
            'roleName' => $roleName,
            'warehouses' => $warehouses,
            'warehouseFilter' => $warehouseFilter,
            'periodDays' => $periodDays,
            'stats' => $stats,
            'trendLabels' => array_column($dailyBuckets, 'label'),
            'trendInSeries' => array_column($dailyBuckets, 'in'),
            'trendOutSeries' => array_column($dailyBuckets, 'out'),
            'categoryLabels' => array_keys($topCategories),
            'categoryQuantities' => array_values($topCategories),
            'criticalItems' => $criticalItemsTop10,
            'recentLedgers' => $recentLedgers,
            'recentUsers' => $recentUsers,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
