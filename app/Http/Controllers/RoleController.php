<?php

namespace App\Http\Controllers;

use App\Http\Requests\Roles\UpdateRolePermissionsRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display all roles with permission and user counts.
     */
    public function index(): View
    {
        $roles = Role::query()
            ->withCount(['permissions', 'users'])
            ->orderBy('id')
            ->get();

        $totalPermissions = Permission::query()->count();

        return view('roles.index', [
            'roles' => $roles,
            'totalPermissions' => $totalPermissions,
        ]);
    }

    /**
     * Show permission matrix editor for a specific role.
     */
    public function edit(Role $role): View
    {
        $permissionsByModule = Permission::query()
            ->orderBy('id')
            ->get()
            ->groupBy('module');

        $assignedPermissions = $role->permissions()->pluck('name')->all();

        $moduleLabels = [
            'dashboard' => 'Dashboard',
            'users' => 'Manajemen Pengguna & Hak Akses',
            'items' => 'Master Data Barang',
            'categories' => 'Kategori Barang',
            'units' => 'Satuan Barang',
            'suppliers' => 'Data Supplier',
            'warehouses' => 'Data Gudang',
            'locations' => 'Lokasi / Rak / Bin',
            'inbound' => 'Transaksi Barang Masuk',
            'outbound' => 'Transaksi Barang Keluar',
            'stocks' => 'Manajemen Stok & Kartu Stok',
            'stock_opnames' => 'Stock Opname',
            'reports' => 'Laporan',
            'notifications' => 'Notifikasi',
            'settings' => 'Pengaturan Sistem & Backup',
            'audit_logs' => 'Audit Log',
        ];

        return view('roles.edit', [
            'role' => $role,
            'permissionsByModule' => $permissionsByModule,
            'assignedPermissions' => $assignedPermissions,
            'moduleLabels' => $moduleLabels,
        ]);
    }

    /**
     * Update role description and assigned permissions.
     */
    public function update(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();
        $selectedPermissions = $validated['permissions'] ?? [];

        // Keep core user & role administration permissions locked on Super Admin to prevent lockout.
        if ($role->name === 'Super Admin') {
            $lockedPermissions = [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'roles.manage',
            ];

            $selectedPermissions = array_values(array_unique(array_merge($selectedPermissions, $lockedPermissions)));
        }

        $oldPermissions = $role->permissions()->pluck('name')->values()->all();

        DB::transaction(function () use ($role, $validated, $selectedPermissions, $oldPermissions, $request): void {
            $role->update([
                'description' => $validated['description'] ?? $role->description,
            ]);

            $role->syncPermissions($selectedPermissions);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => AuditLog::ACTION_UPDATE,
                'module' => 'roles',
                'record_id' => $role->id,
                'old_values' => ['permissions' => $oldPermissions],
                'new_values' => ['permissions' => $selectedPermissions],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()
            ->route('roles.index')
            ->with('success', "Hak akses untuk role {$role->name} berhasil diperbarui.");
    }
}
