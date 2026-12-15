<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Seed default roles and granular module permissions from PRD Bab 2B.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'web';

        $permissionDefinitions = [
            // 1. Dashboard
            ['name' => 'dashboard.view', 'module' => 'dashboard', 'action' => 'view', 'description' => 'Melihat dashboard ringkasan KPI dan grafik'],

            // 2. Manajemen Pengguna & Hak Akses
            ['name' => 'users.view', 'module' => 'users', 'action' => 'view', 'description' => 'Melihat daftar pengguna'],
            ['name' => 'users.create', 'module' => 'users', 'action' => 'create', 'description' => 'Menambah pengguna baru'],
            ['name' => 'users.update', 'module' => 'users', 'action' => 'update', 'description' => 'Mengubah data atau status pengguna'],
            ['name' => 'users.delete', 'module' => 'users', 'action' => 'delete', 'description' => 'Menghapus atau menonaktifkan pengguna'],
            ['name' => 'roles.manage', 'module' => 'users', 'action' => 'manage', 'description' => 'Mengatur peran dan matriks hak akses'],

            // 3. Master Data Barang
            ['name' => 'items.view', 'module' => 'items', 'action' => 'view', 'description' => 'Melihat master data barang'],
            ['name' => 'items.create', 'module' => 'items', 'action' => 'create', 'description' => 'Menambah data barang'],
            ['name' => 'items.update', 'module' => 'items', 'action' => 'update', 'description' => 'Mengubah data barang'],
            ['name' => 'items.delete', 'module' => 'items', 'action' => 'delete', 'description' => 'Menonaktifkan atau menghapus data barang'],
            ['name' => 'items.import', 'module' => 'items', 'action' => 'import', 'description' => 'Mengimpor data barang dari Excel/CSV'],
            ['name' => 'items.export', 'module' => 'items', 'action' => 'export', 'description' => 'Mengekspor data barang'],

            // 4. Kategori Barang
            ['name' => 'categories.view', 'module' => 'categories', 'action' => 'view', 'description' => 'Melihat daftar kategori barang'],
            ['name' => 'categories.create', 'module' => 'categories', 'action' => 'create', 'description' => 'Menambah kategori barang'],
            ['name' => 'categories.update', 'module' => 'categories', 'action' => 'update', 'description' => 'Mengubah kategori barang'],
            ['name' => 'categories.delete', 'module' => 'categories', 'action' => 'delete', 'description' => 'Menghapus kategori barang'],

            // 5. Satuan Barang
            ['name' => 'units.view', 'module' => 'units', 'action' => 'view', 'description' => 'Melihat daftar satuan barang'],
            ['name' => 'units.create', 'module' => 'units', 'action' => 'create', 'description' => 'Menambah satuan barang'],
            ['name' => 'units.update', 'module' => 'units', 'action' => 'update', 'description' => 'Mengubah satuan barang'],
            ['name' => 'units.delete', 'module' => 'units', 'action' => 'delete', 'description' => 'Menghapus satuan barang'],

            // 6. Data Supplier
            ['name' => 'suppliers.view', 'module' => 'suppliers', 'action' => 'view', 'description' => 'Melihat data supplier'],
            ['name' => 'suppliers.create', 'module' => 'suppliers', 'action' => 'create', 'description' => 'Menambah data supplier'],
            ['name' => 'suppliers.update', 'module' => 'suppliers', 'action' => 'update', 'description' => 'Mengubah data supplier'],
            ['name' => 'suppliers.delete', 'module' => 'suppliers', 'action' => 'delete', 'description' => 'Menghapus data supplier'],

            // 7. Data Gudang
            ['name' => 'warehouses.view', 'module' => 'warehouses', 'action' => 'view', 'description' => 'Melihat data gudang'],
            ['name' => 'warehouses.create', 'module' => 'warehouses', 'action' => 'create', 'description' => 'Menambah data gudang'],
            ['name' => 'warehouses.update', 'module' => 'warehouses', 'action' => 'update', 'description' => 'Mengubah data gudang'],
            ['name' => 'warehouses.delete', 'module' => 'warehouses', 'action' => 'delete', 'description' => 'Menghapus data gudang'],

            // 8. Data Lokasi / Rak / Bin
            ['name' => 'locations.view', 'module' => 'locations', 'action' => 'view', 'description' => 'Melihat lokasi penyimpanan barang'],
            ['name' => 'locations.create', 'module' => 'locations', 'action' => 'create', 'description' => 'Menambah lokasi penyimpanan barang'],
            ['name' => 'locations.update', 'module' => 'locations', 'action' => 'update', 'description' => 'Mengubah lokasi penyimpanan barang'],
            ['name' => 'locations.delete', 'module' => 'locations', 'action' => 'delete', 'description' => 'Menghapus lokasi penyimpanan barang'],

            // 9. Transaksi Barang Masuk
            ['name' => 'inbound.view', 'module' => 'inbound', 'action' => 'view', 'description' => 'Melihat transaksi barang masuk'],
            ['name' => 'inbound.create', 'module' => 'inbound', 'action' => 'create', 'description' => 'Membuat dokumen barang masuk'],
            ['name' => 'inbound.update', 'module' => 'inbound', 'action' => 'update', 'description' => 'Mengubah dokumen barang masuk berstatus draft'],
            ['name' => 'inbound.finalize', 'module' => 'inbound', 'action' => 'finalize', 'description' => 'Memfinalisasi dokumen barang masuk'],
            ['name' => 'inbound.reverse', 'module' => 'inbound', 'action' => 'reverse', 'description' => 'Membuat transaksi pembalik barang masuk'],
            ['name' => 'inbound.export', 'module' => 'inbound', 'action' => 'export', 'description' => 'Mencetak atau mengekspor bukti barang masuk'],

            // 10. Transaksi Barang Keluar
            ['name' => 'outbound.view', 'module' => 'outbound', 'action' => 'view', 'description' => 'Melihat transaksi barang keluar'],
            ['name' => 'outbound.create', 'module' => 'outbound', 'action' => 'create', 'description' => 'Mengajukan permintaan barang keluar'],
            ['name' => 'outbound.update', 'module' => 'outbound', 'action' => 'update', 'description' => 'Mengubah permintaan barang keluar'],
            ['name' => 'outbound.approve', 'module' => 'outbound', 'action' => 'approve', 'description' => 'Menyetujui atau menolak permintaan barang keluar'],
            ['name' => 'outbound.process', 'module' => 'outbound', 'action' => 'process', 'description' => 'Memproses pengeluaran fisik barang'],
            ['name' => 'outbound.export', 'module' => 'outbound', 'action' => 'export', 'description' => 'Mencetak atau mengekspor bukti barang keluar'],

            // 11. Manajemen Stok & Kartu Stok
            ['name' => 'stocks.view', 'module' => 'stocks', 'action' => 'view', 'description' => 'Melihat saldo stok dan kartu stok'],
            ['name' => 'stocks.transfer', 'module' => 'stocks', 'action' => 'transfer', 'description' => 'Melakukan mutasi atau transfer stok antar lokasi'],
            ['name' => 'stocks.export', 'module' => 'stocks', 'action' => 'export', 'description' => 'Mengekspor kartu stok'],

            // 12. Stock Opname
            ['name' => 'stock_opnames.view', 'module' => 'stock_opnames', 'action' => 'view', 'description' => 'Melihat sesi stock opname'],
            ['name' => 'stock_opnames.create', 'module' => 'stock_opnames', 'action' => 'create', 'description' => 'Membuat sesi stock opname'],
            ['name' => 'stock_opnames.update', 'module' => 'stock_opnames', 'action' => 'update', 'description' => 'Menginput hasil hitung fisik stock opname'],
            ['name' => 'stock_opnames.submit', 'module' => 'stock_opnames', 'action' => 'submit', 'description' => 'Mengajukan hasil stock opname untuk persetujuan'],
            ['name' => 'stock_opnames.approve', 'module' => 'stock_opnames', 'action' => 'approve', 'description' => 'Menyetujui hasil stock opname dan penyesuaian stok'],
            ['name' => 'stock_opnames.export', 'module' => 'stock_opnames', 'action' => 'export', 'description' => 'Mencetak berita acara stock opname'],

            // 13. Laporan
            ['name' => 'reports.view', 'module' => 'reports', 'action' => 'view', 'description' => 'Melihat seluruh jenis laporan inventori'],
            ['name' => 'reports.export', 'module' => 'reports', 'action' => 'export', 'description' => 'Mengekspor laporan ke PDF dan Excel'],

            // 14. Notifikasi
            ['name' => 'notifications.view', 'module' => 'notifications', 'action' => 'view', 'description' => 'Melihat notifikasi sistem'],
            ['name' => 'notifications.manage', 'module' => 'notifications', 'action' => 'manage', 'description' => 'Mengelola status baca dan preferensi notifikasi'],

            // 15. Pengaturan Sistem & Backup
            ['name' => 'settings.view', 'module' => 'settings', 'action' => 'view', 'description' => 'Melihat pengaturan sistem'],
            ['name' => 'settings.update', 'module' => 'settings', 'action' => 'update', 'description' => 'Mengubah profil organisasi dan konfigurasi aplikasi'],
            ['name' => 'settings.backup', 'module' => 'settings', 'action' => 'backup', 'description' => 'Menjalankan backup dan restore database'],

            // 16. Audit Log
            ['name' => 'audit_logs.view', 'module' => 'audit_logs', 'action' => 'view', 'description' => 'Melihat catatan audit log'],
            ['name' => 'audit_logs.export', 'module' => 'audit_logs', 'action' => 'export', 'description' => 'Mengekspor catatan audit log'],
        ];

        $allPermissionNames = [];

        foreach ($permissionDefinitions as $definition) {
            $permission = Permission::query()->updateOrCreate(
                ['name' => $definition['name'], 'guard_name' => $guard],
                [
                    'module' => $definition['module'],
                    'action' => $definition['action'],
                    'description' => $definition['description'],
                ]
            );

            $allPermissionNames[] = $permission->name;
        }

        $roles = [
            'Super Admin' => [
                'description' => 'Akses penuh ke seluruh 16 modul, manajemen pengguna, hak akses, pengaturan sistem, dan backup/restore.',
                'permissions' => $allPermissionNames,
            ],
            'Manajer' => [
                'description' => 'Menyetujui transaksi barang keluar dan hasil stock opname, serta memantau dashboard, master data, transaksi, laporan, dan audit log.',
                'permissions' => [
                    'dashboard.view',
                    'items.view',
                    'categories.view',
                    'units.view',
                    'suppliers.view',
                    'warehouses.view',
                    'locations.view',
                    'inbound.view',
                    'inbound.export',
                    'outbound.view',
                    'outbound.approve',
                    'outbound.export',
                    'stocks.view',
                    'stocks.export',
                    'stock_opnames.view',
                    'stock_opnames.create',
                    'stock_opnames.approve',
                    'stock_opnames.export',
                    'reports.view',
                    'reports.export',
                    'notifications.view',
                    'notifications.manage',
                    'audit_logs.view',
                    'audit_logs.export',
                ],
            ],
            'Staf Gudang' => [
                'description' => 'Mengelola data master, memproses barang masuk/keluar, mutasi stok, dan menginput hasil stock opname.',
                'permissions' => [
                    'dashboard.view',
                    'items.view',
                    'items.create',
                    'items.update',
                    'items.delete',
                    'items.import',
                    'items.export',
                    'categories.view',
                    'categories.create',
                    'categories.update',
                    'categories.delete',
                    'units.view',
                    'units.create',
                    'units.update',
                    'units.delete',
                    'suppliers.view',
                    'suppliers.create',
                    'suppliers.update',
                    'suppliers.delete',
                    'warehouses.view',
                    'warehouses.create',
                    'warehouses.update',
                    'warehouses.delete',
                    'locations.view',
                    'locations.create',
                    'locations.update',
                    'locations.delete',
                    'inbound.view',
                    'inbound.create',
                    'inbound.update',
                    'inbound.finalize',
                    'inbound.reverse',
                    'inbound.export',
                    'outbound.view',
                    'outbound.create',
                    'outbound.update',
                    'outbound.process',
                    'outbound.export',
                    'stocks.view',
                    'stocks.transfer',
                    'stocks.export',
                    'stock_opnames.view',
                    'stock_opnames.create',
                    'stock_opnames.update',
                    'stock_opnames.submit',
                    'stock_opnames.export',
                    'notifications.view',
                    'notifications.manage',
                ],
            ],
            'Auditor' => [
                'description' => 'Akses hanya-baca untuk melihat dashboard, seluruh jenis laporan, dan audit log.',
                'permissions' => [
                    'dashboard.view',
                    'reports.view',
                    'reports.export',
                    'audit_logs.view',
                    'audit_logs.export',
                    'notifications.view',
                ],
            ],
        ];

        foreach ($roles as $roleName => $roleData) {
            $role = Role::query()->updateOrCreate(
                ['name' => $roleName, 'guard_name' => $guard],
                ['description' => $roleData['description']]
            );

            $role->syncPermissions($roleData['permissions']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
