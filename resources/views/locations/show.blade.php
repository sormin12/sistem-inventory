<x-app-layout title="Detail Lokasi {{ $location->code }}">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('locations.index') }}" class="text-slate-600 hover:text-slate-900">Lokasi</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">{{ $location->code }}</span>
        </nav>
    </x-slot>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">{{ $location->code }}</span>
                <span class="rounded border px-2 py-0.5 text-xs font-medium {{ $location->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                    {{ $location->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
            <h1 class="mt-2 text-xl sm:text-2xl font-semibold text-slate-900">
                {{ $location->warehouse?->name }} &bull; {{ $location->rack_zone }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Bin/Posisi: {{ $location->bin_position ?: '-' }} &bull;
                Kapasitas: <span class="font-mono tabular-nums">{{ $location->capacity !== null ? number_format((float) $location->capacity, 2, ',', '.') : 'Tidak dibatasi' }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @can('locations.update')
                <a href="{{ route('locations.edit', $location) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md">
                    Ubah Lokasi
                </a>
            @endcan
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Isi Stok pada Lokasi Ini</h2>
            <p class="text-xs text-slate-600">Total stok tercatat: <span class="font-mono font-semibold text-slate-900 tabular-nums">{{ number_format($totalStock, 2, ',', '.') }}</span></p>
        </div>

        @if ($stocks->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm font-medium text-slate-900">Lokasi ini saat ini kosong.</p>
                <p class="mt-1 text-sm text-slate-600">Stok barang akan tampil di sini setelah transaksi barang masuk atau mutasi ke lokasi ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">SKU</th>
                            <th scope="col" class="px-5 py-3">Nama Barang</th>
                            <th scope="col" class="px-5 py-3">Kategori</th>
                            <th scope="col" class="px-5 py-3">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($stocks as $stock)
                            <tr>
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ $stock->item?->sku_code }}</td>
                                <td class="px-5 py-3.5 font-medium text-slate-900">{{ $stock->item?->name }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $stock->item?->category?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5 font-mono text-sm font-semibold text-slate-900 tabular-nums">
                                    {{ number_format((float) $stock->quantity, 2, ',', '.') }} {{ $stock->item?->unit?->abbreviation }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($stocks->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $stocks->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
