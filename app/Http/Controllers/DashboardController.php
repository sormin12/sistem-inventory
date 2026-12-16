<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\Location;
use App\Models\OutboundTransaction;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    /**
     * Render the role-aware inventory dashboard using live database counts.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $roleName = $user->getRoleNames()->first() ?? 'Belum Ditetapkan';

        $lowStockItemsCount = Item::query()
            ->where('is_active', true)
            ->whereRaw('COALESCE((SELECT SUM(quantity) FROM item_stocks WHERE item_stocks.item_id = items.id), 0) <= items.min_stock')
            ->count();

        $stats = [
            'active_users' => User::query()->where('is_active', true)->count(),
            'total_users' => User::query()->count(),
            'total_roles' => Role::query()->count(),
            'total_items' => Item::query()->where('is_active', true)->count(),
            'low_stock_items' => $lowStockItemsCount,
            'total_categories' => Category::query()->where('is_active', true)->count(),
            'total_suppliers' => Supplier::query()->where('is_active', true)->count(),
            'total_warehouses' => Warehouse::query()->where('is_active', true)->count(),
            'total_locations' => Location::query()->where('is_active', true)->count(),
            'total_units' => Unit::query()->where('is_active', true)->count(),
            'inbound_count' => InboundTransaction::query()->count(),
            'pending_outbound_count' => OutboundTransaction::query()
                ->where('status', OutboundTransaction::STATUS_PENDING)
                ->count(),
            'opname_submitted_count' => StockOpname::query()
                ->where('status', StockOpname::STATUS_SUBMITTED)
                ->count(),
        ];

        $recentUsers = $user->hasRole('Super Admin')
            ? User::query()->with('roles')->latest()->limit(5)->get()
            : collect();

        $recentAuditLogs = $user->can('audit_logs.view')
            ? AuditLog::query()->with('user')->latest('created_at')->limit(6)->get()
            : collect();

        return view('dashboard', [
            'user' => $user,
            'roleName' => $roleName,
            'stats' => $stats,
            'recentUsers' => $recentUsers,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
