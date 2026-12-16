<?php

namespace App\Support;

use App\Models\User;

class NavigationMenu
{
    /**
     * Build sidebar navigation groups filtered by the logged-in user's permissions/roles.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $groups = [
            [
                'label' => 'Ringkasan',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'route' => 'dashboard',
                        'active' => request()->routeIs('dashboard'),
                        'icon' => 'dashboard',
                        'permission' => 'dashboard.view',
                        'available' => true,
                    ],
                ],
            ],
            [
                'label' => 'Operasional Gudang',
                'items' => [
                    [
                        'label' => 'Barang Masuk',
                        'route' => 'inbound.index',
                        'active' => request()->routeIs('inbound.*'),
                        'icon' => 'inbound',
                        'permission' => 'inbound.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Barang Keluar',
                        'route' => 'outbound.index',
                        'active' => request()->routeIs('outbound.*'),
                        'icon' => 'outbound',
                        'permission' => 'outbound.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Transfer Stok',
                        'route' => 'transfers.index',
                        'active' => request()->routeIs('transfers.*'),
                        'icon' => 'stocks',
                        'permission' => 'stocks.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Kartu Stok',
                        'route' => 'stock-ledgers.index',
                        'active' => request()->routeIs('stock-ledgers.*'),
                        'icon' => 'stocks',
                        'permission' => 'stocks.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Stock Opname',
                        'route' => 'stock-opnames.index',
                        'active' => request()->routeIs('stock-opnames.*'),
                        'icon' => 'opname',
                        'permission' => 'stock_opnames.view',
                        'available' => true,
                    ],
                ],
            ],
            [
                'label' => 'Data Master',
                'items' => [
                    [
                        'label' => 'Master Barang',
                        'route' => 'items.index',
                        'active' => request()->routeIs('items.*'),
                        'icon' => 'items',
                        'permission' => 'items.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Kategori & Satuan',
                        'route' => 'categories.index',
                        'active' => request()->routeIs('categories.*') || request()->routeIs('units.*'),
                        'icon' => 'categories',
                        'permission' => 'categories.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Data Supplier',
                        'route' => 'suppliers.index',
                        'active' => request()->routeIs('suppliers.*'),
                        'icon' => 'suppliers',
                        'permission' => 'suppliers.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Gudang & Lokasi',
                        'route' => 'warehouses.index',
                        'active' => request()->routeIs('warehouses.*') || request()->routeIs('locations.*'),
                        'icon' => 'warehouses',
                        'permission' => 'warehouses.view',
                        'available' => true,
                    ],
                ],
            ],
            [
                'label' => 'Pengawasan & Laporan',
                'items' => [
                    [
                        'label' => 'Laporan Inventori',
                        'route' => 'reports.index',
                        'active' => request()->routeIs('reports.*'),
                        'icon' => 'reports',
                        'permission' => 'reports.view',
                        'available' => true,
                    ],
                    [
                        'label' => 'Audit Log',
                        'route' => null,
                        'active' => false,
                        'icon' => 'audit',
                        'permission' => 'audit_logs.view',
                        'available' => false,
                    ],
                ],
            ],
            [
                'label' => 'Administrasi',
                'items' => [
                    [
                        'label' => 'Manajemen User',
                        'route' => 'users.index',
                        'active' => request()->routeIs('users.*'),
                        'icon' => 'users',
                        'role' => 'Super Admin',
                        'available' => true,
                    ],
                    [
                        'label' => 'Role & Hak Akses',
                        'route' => 'roles.index',
                        'active' => request()->routeIs('roles.*'),
                        'icon' => 'roles',
                        'role' => 'Super Admin',
                        'available' => true,
                    ],
                    [
                        'label' => 'Pengaturan Sistem',
                        'route' => null,
                        'active' => false,
                        'icon' => 'settings',
                        'permission' => 'settings.view',
                        'available' => false,
                    ],
                ],
            ],
        ];

        $visibleGroups = [];

        foreach ($groups as $group) {
            $filteredItems = array_values(array_filter($group['items'], function (array $item) use ($user): bool {
                if (isset($item['role'])) {
                    return $user->hasRole($item['role']);
                }

                if (isset($item['permission'])) {
                    return $user->can($item['permission']);
                }

                return true;
            }));

            if ($filteredItems !== []) {
                $group['items'] = $filteredItems;
                $visibleGroups[] = $group;
            }
        }

        return $visibleGroups;
    }
}
