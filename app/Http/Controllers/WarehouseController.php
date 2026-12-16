<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Warehouses\StoreWarehouseRequest;
use App\Http\Requests\Warehouses\UpdateWarehouseRequest;
use App\Models\AuditLog;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    use LogsAudit;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Warehouse::query()
            ->withCount('locations')
            ->withSum('itemStocks', 'quantity');

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('code', $like, $term)
                    ->orWhere('name', $like, $term)
                    ->orWhere('address', $like, $term);
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $warehouses = $query->orderBy('code')->paginate(12)->withQueryString();

        return view('warehouses.index', [
            'warehouses' => $warehouses,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalWarehouses' => Warehouse::query()->count(),
            'activeWarehouses' => Warehouse::query()->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('warehouses.create');
    }

    public function store(StoreWarehouseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $warehouse = DB::transaction(function () use ($validated, $request): Warehouse {
            $created = Warehouse::query()->create([
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'address' => $this->nullableString($validated, 'address'),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'warehouses', $created->id, null, [
                'code' => $created->code,
                'name' => $created->name,
                'is_active' => $created->is_active,
            ]);

            return $created;
        });

        return redirect()
            ->route('warehouses.index')
            ->with('success', "Gudang {$warehouse->name} ({$warehouse->code}) berhasil ditambahkan.");
    }

    public function show(Warehouse $warehouse): View
    {
        $locations = $warehouse->locations()
            ->withSum('itemStocks', 'quantity')
            ->orderBy('code')
            ->paginate(12);

        $totalStock = (float) $warehouse->itemStocks()->sum('quantity');

        return view('warehouses.show', [
            'warehouse' => $warehouse,
            'locations' => $locations,
            'totalStock' => $totalStock,
        ]);
    }

    public function edit(Warehouse $warehouse): View
    {
        return view('warehouses.edit', [
            'warehouse' => $warehouse,
        ]);
    }

    public function update(UpdateWarehouseRequest $request, Warehouse $warehouse): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $warehouse, $request): void {
            $oldValues = [
                'code' => $warehouse->code,
                'name' => $warehouse->name,
                'address' => $warehouse->address,
                'is_active' => $warehouse->is_active,
            ];

            $warehouse->update([
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'address' => $this->nullableString($validated, 'address'),
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'warehouses', $warehouse->id, $oldValues, [
                'code' => $warehouse->code,
                'name' => $warehouse->name,
                'address' => $warehouse->address,
                'is_active' => $warehouse->is_active,
            ]);
        });

        return redirect()
            ->route('warehouses.index')
            ->with('success', "Gudang {$warehouse->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $oldStatus = $warehouse->is_active;
        $newStatus = ! $oldStatus;

        DB::transaction(function () use ($warehouse, $oldStatus, $newStatus, $request): void {
            $warehouse->update(['is_active' => $newStatus]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'warehouses', $warehouse->id, [
                'is_active' => $oldStatus,
            ], [
                'is_active' => $newStatus,
            ]);
        });

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('warehouses.index')
            ->with('success', "Gudang {$warehouse->name} berhasil {$label}.");
    }

    public function destroy(Request $request, Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->itemStocks()->where('quantity', '>', 0)->exists()) {
            return redirect()
                ->route('warehouses.index')
                ->with('error', "Gudang {$warehouse->name} masih memiliki saldo stok aktif. Pindahkan stok terlebih dahulu.");
        }

        if ($warehouse->locations()->exists()) {
            return redirect()
                ->route('warehouses.index')
                ->with('error', "Gudang {$warehouse->name} masih memiliki lokasi/rak terdaftar. Hapus lokasi tersebut terlebih dahulu.");
        }

        DB::transaction(function () use ($warehouse, $request): void {
            $oldValues = [
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ];

            $warehouse->update(['is_active' => false]);
            $warehouse->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'warehouses', $warehouse->id, $oldValues);
        });

        return redirect()
            ->route('warehouses.index')
            ->with('success', "Gudang {$warehouse->name} berhasil dihapus.");
    }
}
