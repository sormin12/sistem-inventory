<x-app-layout title="Detail Barang {{ $item->sku_code }}">
    @php
        $stockStatus = $item->stockStatus();
        $totalQty = $item->totalStock();
    @endphp
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('items.index') }}" class="text-slate-600 hover:text-slate-900">Master Barang</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">{{ $item->sku_code }}</span>
        </nav>
    </x-slot>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
        <div class="flex items-start gap-4">
            @if ($item->image_path)
                <img
                    src="{{ asset('storage/' . $item->image_path) }}"
                    alt="{{ $item->name }}"
                    width="80"
                    height="80"
                    class="w-20 h-20 rounded-md object-cover border border-slate-200 shrink-0"
                />
            @else
                <span class="inline-flex items-center justify-center w-20 h-20 rounded-md bg-slate-100 border border-slate-200 font-mono text-lg font-semibold text-slate-700 shrink-0">
                    {{ mb_strtoupper(mb_substr($item->sku_code, 0, 3)) }}
                </span>
            @endif

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">{{ $item->sku_code }}</span>
                    <span class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-xs font-medium {{ $stockStatus['classes'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $stockStatus['dot'] }}" aria-hidden="true"></span>
                        {{ $stockStatus['label'] }}
                    </span>
                </div>
                <h1 class="mt-2 text-xl sm:text-2xl font-semibold text-slate-900">{{ $item->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Kategori: <span class="font-medium text-slate-900">{{ $item->category?->name ?? '-' }}</span> &bull;
                    Satuan: <span class="font-medium text-slate-900">{{ $item->unit?->name }} ({{ $item->unit?->abbreviation }})</span>
                </p>
                @if ($item->description)
                    <p class="mt-2 text-sm text-slate-700 max-w-2xl">{{ $item->description }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-3 shrink-0">
            @can('items.update')
                <a href="{{ route('items.edit', $item) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md">
                    Ubah Barang
                </a>
            @endcan
        </div>
    </section>

    <section class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-lg p-4">
            <p class="text-xs font-medium text-slate-600">Harga Beli</p>
            <p class="mt-1 text-lg font-semibold text-slate-900 font-mono tabular-nums">Rp {{ number_format((float) $item->purchase_price, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
            <p class="text-xs font-medium text-slate-600">Harga Jual</p>
            <p class="mt-1 text-lg font-semibold text-slate-900 font-mono tabular-nums">Rp {{ number_format((float) $item->selling_price, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
            <p class="text-xs font-medium text-slate-600">Total Stok Saat Ini</p>
            <p class="mt-1 text-lg font-semibold text-slate-900 font-mono tabular-nums">{{ number_format($totalQty, 2, ',', '.') }} {{ $item->unit?->abbreviation }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
            <p class="text-xs font-medium text-slate-600">Batas Stok Minimum</p>
            <p class="mt-1 text-lg font-semibold text-slate-900 font-mono tabular-nums">{{ number_format((float) $item->min_stock, 2, ',', '.') }} {{ $item->unit?->abbreviation }}</p>
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Sebaran Stok per Gudang & Lokasi</h2>
        </div>

        @if ($stocks->isEmpty())
            <div class="p-6 text-sm text-slate-600">
                Barang ini belum memiliki saldo stok di lokasi gudang mana pun. Saldo akan bertambah setelah transaksi barang masuk berstatus final.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Gudang</th>
                            <th scope="col" class="px-5 py-3">Lokasi (Rak / Bin)</th>
                            <th scope="col" class="px-5 py-3 text-right">Saldo Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($stocks as $stock)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $stock->warehouse?->name }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">
                                    {{ $stock->location?->code }} ({{ $stock->location?->rack_zone }})
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-semibold text-slate-900 tabular-nums">
                                    {{ number_format((float) $stock->quantity, 2, ',', '.') }} {{ $item->unit?->abbreviation }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-app-layout>
