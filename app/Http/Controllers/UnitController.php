<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Units\StoreUnitRequest;
use App\Http\Requests\Units\UpdateUnitRequest;
use App\Models\AuditLog;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UnitController extends Controller
{
    use LogsAudit;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Unit::query()->withCount('items');

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('name', $like, $term)
                    ->orWhere('abbreviation', $like, $term);
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $units = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('units.index', [
            'units' => $units,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalUnits' => Unit::query()->count(),
        ]);
    }

    public function create(): View
    {
        return view('units.create');
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $unit = DB::transaction(function () use ($validated, $request): Unit {
            $created = Unit::query()->create([
                'name' => trim($validated['name']),
                'abbreviation' => strtolower(trim($validated['abbreviation'])),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'units', $created->id, null, [
                'name' => $created->name,
                'abbreviation' => $created->abbreviation,
                'is_active' => $created->is_active,
            ]);

            return $created;
        });

        return redirect()
            ->route('units.index')
            ->with('success', "Satuan {$unit->name} ({$unit->abbreviation}) berhasil ditambahkan.");
    }

    public function edit(Unit $unit): View
    {
        return view('units.edit', [
            'unit' => $unit,
        ]);
    }

    public function update(UpdateUnitRequest $request, Unit $unit): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $unit, $request): void {
            $oldValues = [
                'name' => $unit->name,
                'abbreviation' => $unit->abbreviation,
                'is_active' => $unit->is_active,
            ];

            $unit->update([
                'name' => trim($validated['name']),
                'abbreviation' => strtolower(trim($validated['abbreviation'])),
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'units', $unit->id, $oldValues, [
                'name' => $unit->name,
                'abbreviation' => $unit->abbreviation,
                'is_active' => $unit->is_active,
            ]);
        });

        return redirect()
            ->route('units.index')
            ->with('success', "Satuan {$unit->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Unit $unit): RedirectResponse
    {
        $oldStatus = $unit->is_active;
        $newStatus = ! $oldStatus;

        DB::transaction(function () use ($unit, $oldStatus, $newStatus, $request): void {
            $unit->update(['is_active' => $newStatus]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'units', $unit->id, [
                'is_active' => $oldStatus,
            ], [
                'is_active' => $newStatus,
            ]);
        });

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('units.index')
            ->with('success', "Satuan {$unit->name} berhasil {$label}.");
    }

    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        if ($unit->items()->exists()) {
            return redirect()
                ->route('units.index')
                ->with('error', "Satuan {$unit->name} masih digunakan oleh data barang. Nonaktifkan statusnya saja bila tidak dipakai lagi.");
        }

        DB::transaction(function () use ($unit, $request): void {
            $oldValues = [
                'name' => $unit->name,
                'abbreviation' => $unit->abbreviation,
            ];

            $unit->update(['is_active' => false]);
            $unit->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'units', $unit->id, $oldValues);
        });

        return redirect()
            ->route('units.index')
            ->with('success', "Satuan {$unit->name} berhasil dihapus.");
    }
}
