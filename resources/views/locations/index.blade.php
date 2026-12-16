<x-app-layout title="Lokasi Penyimpanan">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Lokasi / Rak / Bin</span>
        </nav>
    </x-slot>

    @include('warehouses.partials.tabs')

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Lokasi Penyimpanan</h1>
            <p class="mt-1 text-sm text-slate-600">
                Struktur bertingkat Gudang, Rak/Zona, dan Bin/Posisi (<span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalLocations) }}</span> lokasi).
            </p>
        </div>

        @can('locations.create')
            <a
                href="{{ route('locations.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Tambah Lokasi
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('locations.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <x-input-label for="search" value="Cari Lokasi" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="Kode, rak/zona, atau bin"
                />
            </div>

            <div class="md:col-span-4">
                <x-input-label for="warehouse_id" value="Filter Gudang" />
                <select
                    id="warehouse_id"
                    name="warehouse_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected((string) $warehouseFilter === (string) $wh->id)>
                            {{ $wh->code }} - {{ $wh->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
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
                @if ($search !== '' || $warehouseFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('locations.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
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
        @if ($locations->isEmpty())
            <div class="p-8 text-center">
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $search !== '' || $warehouseFilter !== '' || $statusFilter !== '' ? 'Tidak ada lokasi yang cocok' : 'Belum ada lokasi penyimpanan' }}
                </h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $search !== '' || $warehouseFilter !== '' || $statusFilter !== '' ? 'Coba ubah filter gudang atau kata kunci pencarian.' : 'Tambahkan lokasi rak dan bin untuk setiap gudang.' }}
                </p>
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Kode Lokasi</th>
                            <th scope="col" class="px-5 py-3.5">Gudang</th>
                            <th scope="col" class="px-5 py-3.5">Rak / Bin</th>
                            <th scope="col" class="px-5 py-3.5">Kapasitas / Stok</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($locations as $loc)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-mono text-xs font-semibold text-blue-800">
                                    <a href="{{ route('locations.show', $loc) }}" class="hover:underline">{{ $loc->code }}</a>
                                </td>
                                <td class="px-5 py-4 text-slate-900">
                                    {{ $loc->warehouse?->name ?? '-' }}
                                </td>
                                <td class="px-5 py-4 text-slate-700">
                                    {{ $loc->rack_zone }}{{ $loc->bin_position ? ' / ' . $loc->bin_position : '' }}
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-slate-700 tabular-nums">
                                    Stok: {{ number_format((float) ($loc->item_stocks_sum_quantity ?? 0), 2, ',', '.') }}
                                    @if ($loc->capacity !== null)
                                        / Kap: {{ number_format((float) $loc->capacity, 2, ',', '.') }}
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium {{ $loc->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $loc->is_active ? 'bg-emerald-700' : 'bg-slate-500' }}" aria-hidden="true"></span>
                                        {{ $loc->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('locations.show', $loc) }}" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">Detail</a>
                                        @can('locations.update')
                                            <a href="{{ route('locations.edit', $loc) }}" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">Ubah</a>
                                            <form method="POST" action="{{ route('locations.toggle-status', $loc) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                                    {{ $loc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endcan
                                        @can('locations.delete')
                                            <button
                                                type="button"
                                                @click="deleteTarget = @js(route('locations.destroy', $loc)); deleteName = @js($loc->code); $dispatch('open-modal', 'confirm-location-deletion')"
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
                @foreach ($locations as $loc)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-semibold text-blue-800">{{ $loc->code }}</p>
                                <p class="font-medium text-slate-900">{{ $loc->warehouse?->name }}</p>
                                <p class="text-xs text-slate-600">{{ $loc->rack_zone }}{{ $loc->bin_position ? ' / ' . $loc->bin_position : '' }}</p>
                            </div>
                            <span class="rounded-md border px-2 py-0.5 text-xs font-medium {{ $loc->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                                {{ $loc->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('locations.show', $loc) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Detail</a>
                            @can('locations.update')
                                <a href="{{ route('locations.edit', $loc) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Ubah</a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($locations->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $locations->links() }}
                </div>
            @endif
        @endif

        <x-modal name="confirm-location-deletion" focusable maxWidth="md">
            <form method="POST" :action="deleteTarget" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-lg font-semibold text-slate-900">Hapus Lokasi</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus lokasi <span class="font-mono font-semibold text-slate-900" x-text="deleteName"></span>?
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-danger-button>Ya, Hapus Lokasi</x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
</x-app-layout>
