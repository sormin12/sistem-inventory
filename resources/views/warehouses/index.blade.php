<x-app-layout title="Data Gudang">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Gudang & Lokasi</span>
        </nav>
    </x-slot>

    @include('warehouses.partials.tabs')

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Daftar Gudang</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalWarehouses) }}</span> gudang terdaftar
                (<span class="font-mono font-medium text-emerald-800 tabular-nums">{{ number_format($activeWarehouses) }}</span> aktif).
            </p>
        </div>

        @can('warehouses.create')
            <a
                href="{{ route('warehouses.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Tambah Gudang
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('warehouses.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-7">
                <x-input-label for="search" value="Cari Gudang" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="Kode, nama, atau alamat gudang"
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="status" value="Status" />
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua</option>
                    <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Terapkan</x-primary-button>
                @if ($search !== '' || $statusFilter !== '')
                    <a
                        href="{{ route('warehouses.index') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section
        class="bg-white border border-slate-200 rounded-lg overflow-hidden"
        x-data="{ deleteTarget: null, deleteName: '' }"
    >
        @if ($warehouses->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $statusFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada gudang yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Ubah kata kunci pencarian atau reset filter untuk melihat semua gudang.</p>
                    <div class="mt-5">
                        <a href="{{ route('warehouses.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                            Tampilkan Semua Gudang
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada data gudang</h2>
                    <p class="mt-1 text-sm text-slate-600">Tambahkan gudang terlebih dahulu sebelum membuat lokasi rak dan bin.</p>
                    @can('warehouses.create')
                        <div class="mt-5">
                            <a href="{{ route('warehouses.create') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md">
                                Tambah Gudang
                            </a>
                        </div>
                    @endcan
                @endif
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Kode & Nama Gudang</th>
                            <th scope="col" class="px-5 py-3.5">Alamat</th>
                            <th scope="col" class="px-5 py-3.5">Lokasi / Saldo Stok</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($warehouses as $warehouse)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <a href="{{ route('warehouses.show', $warehouse) }}" class="font-medium text-blue-800 hover:underline">
                                        {{ $warehouse->name }}
                                    </a>
                                    <p class="font-mono text-xs text-slate-600">{{ $warehouse->code }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-700 max-w-xs truncate">
                                    {{ $warehouse->address ?: '-' }}
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-slate-700 tabular-nums">
                                    {{ $warehouse->locations_count }} lokasi &bull; {{ number_format((float) ($warehouse->item_stocks_sum_quantity ?? 0), 2, ',', '.') }} unit
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium {{ $warehouse->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $warehouse->is_active ? 'bg-emerald-700' : 'bg-slate-500' }}" aria-hidden="true"></span>
                                        {{ $warehouse->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('warehouses.show', $warehouse) }}" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                            Detail
                                        </a>
                                        @can('warehouses.update')
                                            <a href="{{ route('warehouses.edit', $warehouse) }}" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                                Ubah
                                            </a>
                                            <form method="POST" action="{{ route('warehouses.toggle-status', $warehouse) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                                    {{ $warehouse->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endcan
                                        @can('warehouses.delete')
                                            <button
                                                type="button"
                                                @click="deleteTarget = @js(route('warehouses.destroy', $warehouse)); deleteName = @js($warehouse->name); $dispatch('open-modal', 'confirm-warehouse-deletion')"
                                                class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-800 hover:bg-red-100"
                                            >
                                                Hapus
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($warehouses as $warehouse)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="font-mono text-xs font-semibold text-blue-800">{{ $warehouse->code }}</span>
                                <p class="font-medium text-slate-900">{{ $warehouse->name }}</p>
                                <p class="text-xs text-slate-600">{{ $warehouse->address ?: 'Alamat belum diisi' }}</p>
                            </div>
                            <span class="rounded-md border px-2 py-0.5 text-xs font-medium {{ $warehouse->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                                {{ $warehouse->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <p class="font-mono text-xs text-slate-600 tabular-nums">
                            {{ $warehouse->locations_count }} lokasi &bull; {{ number_format((float) ($warehouse->item_stocks_sum_quantity ?? 0), 2, ',', '.') }} unit
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('warehouses.show', $warehouse) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Detail</a>
                            @can('warehouses.update')
                                <a href="{{ route('warehouses.edit', $warehouse) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Ubah</a>
                            @endcan
                            @can('warehouses.delete')
                                <button
                                    type="button"
                                    @click="deleteTarget = @js(route('warehouses.destroy', $warehouse)); deleteName = @js($warehouse->name); $dispatch('open-modal', 'confirm-warehouse-deletion')"
                                    class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-800"
                                >
                                    Hapus
                                </button>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($warehouses->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $warehouses->links() }}
                </div>
            @endif
        @endif

        <x-modal name="confirm-warehouse-deletion" focusable maxWidth="md">
            <form method="POST" :action="deleteTarget" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-lg font-semibold text-slate-900">Hapus Gudang</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus gudang <span class="font-semibold text-slate-900" x-text="deleteName"></span>? Gudang yang masih memiliki lokasi atau saldo stok aktif tidak dapat dihapus.
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-danger-button>Ya, Hapus Gudang</x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
</x-app-layout>
