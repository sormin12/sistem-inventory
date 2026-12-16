<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Locations\StoreLocationRequest;
use App\Http\Requests\Locations\UpdateLocationRequest;
use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LocationController extends Controller
{
    use LogsAudit;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $warehouseFilter = trim((string) $request->query('warehouse_id', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Location::query()
            ->with('warehouse')
            ->withSum('itemStocks', 'quantity');

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('code', $like, $term)
                    ->orWhere('rack_zone', $like, $term)
                    ->orWhere('bin_position', $like, $term);
            });
        }

        if ($warehouseFilter !== '') {
            $query->where('warehouse_id', (int) $warehouseFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $locations = $query->orderBy('code')->paginate(12)->withQueryString();
        $warehouses = Warehouse::query()->orderBy('name')->get();

        return view('locations.index', [
            'locations' => $locations,
            'warehouses' => $warehouses,
            'search' => $search,
            'warehouseFilter' => $warehouseFilter,
            'statusFilter' => $statusFilter,
            'totalLocations' => Location::query()->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $defaultWarehouseId = $request->query('warehouse_id');

        return view('locations.create', [
            'warehouses' => $warehouses,
            'defaultWarehouseId' => $defaultWarehouseId,
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $location = DB::transaction(function () use ($validated, $request): Location {
            $created = Location::query()->create([
                'warehouse_id' => (int) $validated['warehouse_id'],
                'code' => strtoupper(trim($validated['code'])),
                'rack_zone' => trim($validated['rack_zone']),
                'bin_position' => $this->nullableString($validated, 'bin_position'),
                'capacity' => isset($validated['capacity']) && $validated['capacity'] !== '' ? $validated['capacity'] : null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'locations', $created->id, null, [
                'warehouse_id' => $created->warehouse_id,
                'code' => $created->code,
                'rack_zone' => $created->rack_zone,
                'bin_position' => $created->bin_position,
                'capacity' => $created->capacity,
                'is_active' => $created->is_active,
            ]);

            return $created;
        });

        return redirect()
            ->route('locations.index')
            ->with('success', "Lokasi {$location->code} berhasil ditambahkan.");
    }

    public function show(Location $location): View
    {
        $location->load('warehouse');

        $stocks = $location->itemStocks()
            ->with(['item.unit', 'item.category'])
            ->where('quantity', '!=', 0)
            ->orderByDesc('quantity')
            ->paginate(15);

        $totalStock = (float) $location->itemStocks()->sum('quantity');

        return view('locations.show', [
            'location' => $location,
            'stocks' => $stocks,
            'totalStock' => $totalStock,
        ]);
    }

    public function edit(Location $location): View
    {
        $warehouses = Warehouse::query()->orderBy('name')->get();

        return view('locations.edit', [
            'location' => $location,
            'warehouses' => $warehouses,
        ]);
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $location, $request): void {
            $oldValues = [
                'warehouse_id' => $location->warehouse_id,
                'code' => $location->code,
                'rack_zone' => $location->rack_zone,
                'bin_position' => $location->bin_position,
                'capacity' => $location->capacity,
                'is_active' => $location->is_active,
            ];

            $location->update([
                'warehouse_id' => (int) $validated['warehouse_id'],
                'code' => strtoupper(trim($validated['code'])),
                'rack_zone' => trim($validated['rack_zone']),
                'bin_position' => $this->nullableString($validated, 'bin_position'),
                'capacity' => isset($validated['capacity']) && $validated['capacity'] !== '' ? $validated['capacity'] : null,
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'locations', $location->id, $oldValues, [
                'warehouse_id' => $location->warehouse_id,
                'code' => $location->code,
                'rack_zone' => $location->rack_zone,
                'bin_position' => $location->bin_position,
                'capacity' => $location->capacity,
                'is_active' => $location->is_active,
            ]);
        });

        return redirect()
            ->route('locations.index')
            ->with('success', "Lokasi {$location->code} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Location $location): RedirectResponse
    {
        $oldStatus = $location->is_active;
        $newStatus = ! $oldStatus;

        DB::transaction(function () use ($location, $oldStatus, $newStatus, $request): void {
            $location->update(['is_active' => $newStatus]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'locations', $location->id, [
                'is_active' => $oldStatus,
            ], [
                'is_active' => $newStatus,
            ]);
        });

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('locations.index')
            ->with('success', "Lokasi {$location->code} berhasil {$label}.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        if ($location->itemStocks()->where('quantity', '>', 0)->exists()) {
            return redirect()
                ->route('locations.index')
                ->with('error', "Lokasi {$location->code} masih menyimpan stok barang. Pindahkan stok terlebih dahulu.");
        }

        DB::transaction(function () use ($location, $request): void {
            $oldValues = [
                'warehouse_id' => $location->warehouse_id,
                'code' => $location->code,
                'rack_zone' => $location->rack_zone,
            ];

            $location->update(['is_active' => false]);
            $location->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'locations', $location->id, $oldValues);
        });

        return redirect()
            ->route('locations.index')
            ->with('success', "Lokasi {$location->code} berhasil dihapus.");
    }
}
