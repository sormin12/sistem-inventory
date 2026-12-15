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
                        'route' => null,
                        'active' => false,
                        'icon' => 'inbound',
                        'permission' => 'inbound.view',
                        'available' => false,
                    ],
                    [
                        'label' => 'Barang Keluar',
                        'route' => null,
                        'active' => false,
                        'icon' => 'outbound',
                        'permission' => 'outbound.view',
                        'available' => false,
                    ],
                    [
                        'label' => 'Kartu & Mutasi Stok',
                        'route' => null,
                        'active' => false,
                        'icon' => 'stocks',
                        'permission' => 'stocks.view',
                        'available' => false,
                    ],
                    [
                        'label' => 'Stock Opname',
                        'route' => null,
                        'active' => false,
                        'icon' => 'opname',
                        'permission' => 'stock_opnames.view',
                        'available' => false,
                    ],
                ],
            ],
            [
                'label' => 'Data Master',
                'items' => [
                    [
                        'label' => 'Master Barang',
                        'route' => null,
                        'active' => false,
                        'icon' => 'items',
                        'permission' => 'items.view',
                        'available' => false,
                    ],
                    [
                        'label' => 'Kategori & Satuan',
                        'route' => null,
                        'active' => false,
                        'icon' => 'categories',
                        'permission' => 'categories.view',
                        'available' => false,
                    ],
                    [
                        'label' => 'Data Supplier',
                        'route' => null,
                        'active' => false,
                        'icon' => 'suppliers',
                        'permission' => 'suppliers.view',
                        'available' => false,
                    ],
                    [
                        'label' => 'Gudang & Lokasi',
                        'route' => null,
                        'active' => false,
                        'icon' => 'warehouses',
                        'permission' => 'warehouses.view',
                        'available' => false,
                    ],
                ],
            ],
            [
                'label' => 'Pengawasan & Laporan',
                'items' => [
                    [
                        'label' => 'Laporan Inventori',
                        'route' => null,
                        'active' => false,
                        'icon' => 'reports',
                        'permission' => 'reports.view',
                        'available' => false,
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
