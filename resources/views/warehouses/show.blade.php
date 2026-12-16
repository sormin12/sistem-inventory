<x-app-layout title="Detail Gudang {{ $warehouse->name }}">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('warehouses.index') }}" class="text-slate-600 hover:text-slate-900">Gudang</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">{{ $warehouse->code }}</span>
        </nav>
    </x-slot>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">{{ $warehouse->code }}</span>
                <span class="rounded border px-2 py-0.5 text-xs font-medium {{ $warehouse->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                    {{ $warehouse->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
            <h1 class="mt-2 text-xl sm:text-2xl font-semibold text-slate-900">{{ $warehouse->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $warehouse->address ?: 'Alamat gudang belum ditambahkan.' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @can('locations.create')
                <a
                    href="{{ route('locations.create', ['warehouse_id' => $warehouse->id]) }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md"
                >
                    Tambah Lokasi di Gudang Ini
                </a>
            @endcan
            @can('warehouses.update')
                <a
                    href="{{ route('warehouses.edit', $warehouse) }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md"
                >
                    Ubah Gudang
                </a>
            @endcan
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Lokasi Penyimpanan (Rak / Bin)</h2>
                <p class="text-xs text-slate-600">Total saldo stok di gudang ini: <span class="font-mono font-semibold text-slate-900 tabular-nums">{{ number_format($totalStock, 2, ',', '.') }}</span></p>
            </div>
        </div>

        @if ($locations->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm font-medium text-slate-900">Belum ada lokasi penyimpanan di gudang ini.</p>
                <p class="mt-1 text-sm text-slate-600">Tambahkan rak atau bin untuk memetakan penyimpanan barang secara presisi.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Kode Lokasi</th>
                            <th scope="col" class="px-5 py-3">Rak / Zona</th>
                            <th scope="col" class="px-5 py-3">Bin / Posisi</th>
                            <th scope="col" class="px-5 py-3">Kapasitas</th>
                            <th scope="col" class="px-5 py-3">Saldo Stok</th>
                            <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($locations as $loc)
                            <tr>
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-blue-800">
                                    <a href="{{ route('locations.show', $loc) }}" class="hover:underline">{{ $loc->code }}</a>
                                </td>
                                <td class="px-5 py-3.5 text-slate-900">{{ $loc->rack_zone }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $loc->bin_position ?: '-' }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-700 tabular-nums">
                                    {{ $loc->capacity !== null ? number_format((float) $loc->capacity, 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs font-medium text-slate-900 tabular-nums">
                                    {{ number_format((float) ($loc->item_stocks_sum_quantity ?? 0), 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('locations.show', $loc) }}" class="inline-flex items-center justify-center min-h-[36px] px-3 py-1 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                        Lihat Isi Stok
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($locations->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $locations->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
