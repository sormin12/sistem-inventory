<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Suppliers\StoreSupplierRequest;
use App\Http\Requests\Suppliers\UpdateSupplierRequest;
use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    use LogsAudit;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Supplier::query()->withCount('inboundTransactions');

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('code', $like, $term)
                    ->orWhere('name', $like, $term)
                    ->orWhere('contact_person', $like, $term)
                    ->orWhere('email', $like, $term);
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $suppliers = $query->orderBy('code')->paginate(12)->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalSuppliers' => Supplier::query()->count(),
            'activeSuppliers' => Supplier::query()->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $supplier = DB::transaction(function () use ($validated, $request): Supplier {
            $email = $this->nullableString($validated, 'email');

            $created = Supplier::query()->create([
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'contact_person' => $this->nullableString($validated, 'contact_person'),
                'phone' => $this->nullableString($validated, 'phone'),
                'email' => $email !== null ? strtolower($email) : null,
                'address' => $this->nullableString($validated, 'address'),
                'notes' => $this->nullableString($validated, 'notes'),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'suppliers', $created->id, null, [
                'code' => $created->code,
                'name' => $created->name,
                'email' => $created->email,
                'is_active' => $created->is_active,
            ]);

            return $created;
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier {$supplier->name} ({$supplier->code}) berhasil ditambahkan.");
    }

    public function show(Supplier $supplier): View
    {
        $inboundTransactions = $supplier->inboundTransactions()
            ->with('warehouse')
            ->latest('date')
            ->paginate(10);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'inboundTransactions' => $inboundTransactions,
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', [
            'supplier' => $supplier,
        ]);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $supplier, $request): void {
            $oldValues = [
                'code' => $supplier->code,
                'name' => $supplier->name,
                'contact_person' => $supplier->contact_person,
                'phone' => $supplier->phone,
                'email' => $supplier->email,
                'is_active' => $supplier->is_active,
            ];

            $email = $this->nullableString($validated, 'email');

            $supplier->update([
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'contact_person' => $this->nullableString($validated, 'contact_person'),
                'phone' => $this->nullableString($validated, 'phone'),
                'email' => $email !== null ? strtolower($email) : null,
                'address' => $this->nullableString($validated, 'address'),
                'notes' => $this->nullableString($validated, 'notes'),
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'suppliers', $supplier->id, $oldValues, [
                'code' => $supplier->code,
                'name' => $supplier->name,
                'contact_person' => $supplier->contact_person,
                'phone' => $supplier->phone,
                'email' => $supplier->email,
                'is_active' => $supplier->is_active,
            ]);
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier {$supplier->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Supplier $supplier): RedirectResponse
    {
        $oldStatus = $supplier->is_active;
        $newStatus = ! $oldStatus;

        DB::transaction(function () use ($supplier, $oldStatus, $newStatus, $request): void {
            $supplier->update(['is_active' => $newStatus]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'suppliers', $supplier->id, [
                'is_active' => $oldStatus,
            ], [
                'is_active' => $newStatus,
            ]);
        });

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier {$supplier->name} berhasil {$label}.");
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse
    {
        DB::transaction(function () use ($supplier, $request): void {
            $oldValues = [
                'code' => $supplier->code,
                'name' => $supplier->name,
            ];

            $supplier->update(['is_active' => false]);
            $supplier->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'suppliers', $supplier->id, $oldValues);
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier {$supplier->name} berhasil dinonaktifkan dan dihapus (soft delete).");
    }
}
