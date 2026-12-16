<x-app-layout title="Master Data Barang">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Master Barang</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Master Data Barang</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalItems) }}</span> SKU terdaftar &bull;
                <span class="font-mono font-medium text-amber-800 tabular-nums">{{ number_format($criticalOrEmptyCount) }}</span> barang aktif di bawah/sama dengan stok minimum.
            </p>
        </div>

        @can('items.create')
            <a
                href="{{ route('items.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Tambah Barang
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('items.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <x-input-label for="search" value="Cari Barang" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="Kode SKU atau nama barang"
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="category_id" value="Kategori" />
                <select
                    id="category_id"
                    name="category_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryFilter === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <x-input-label for="stock_status" value="Status Stok" />
                <select
                    id="stock_status"
                    name="stock_status"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Kondisi Stok</option>
                    <option value="in_stock" @selected($stockStatusFilter === 'in_stock')>Stok Aman</option>
                    <option value="low_stock" @selected($stockStatusFilter === 'low_stock')>Stok Kritis</option>
                    <option value="out_of_stock" @selected($stockStatusFilter === 'out_of_stock')>Stok Habis</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Terapkan</x-primary-button>
                @if ($search !== '' || $categoryFilter !== '' || $stockStatusFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('items.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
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
        @if ($items->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $categoryFilter !== '' || $stockStatusFilter !== '' || $statusFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada barang yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Tidak ditemukan barang sesuai kata kunci atau filter status stok yang dipilih.</p>
                    <div class="mt-5">
                        <a href="{{ route('items.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                            Tampilkan Semua Barang
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada data barang</h2>
                    <p class="mt-1 text-sm text-slate-600">Tambahkan barang beserta SKU, kategori, satuan, harga beli/jual, dan batas stok minimumnya.</p>
                    @can('items.create')
                        <div class="mt-5">
                            <a href="{{ route('items.create') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md">
                                Tambah Barang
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
                            <th scope="col" class="px-5 py-3.5">SKU & Nama Barang</th>
                            <th scope="col" class="px-5 py-3.5">Kategori / Satuan</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Harga Beli / Jual</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Stok / Min</th>
                            <th scope="col" class="px-5 py-3.5">Status Stok</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($items as $item)
                            @php
                                $stockStatus = $item->stockStatus();
                                $totalQty = $item->totalStock();
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($item->image_path)
                                            <img
                                                src="{{ asset('storage/' . $item->image_path) }}"
                                                alt="{{ $item->name }}"
                                                width="40"
                                                height="40"
                                                class="w-10 h-10 rounded-md object-cover border border-slate-200 shrink-0"
                                            />
                                        @else
                                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-md bg-slate-100 border border-slate-200 font-mono text-xs font-semibold text-slate-700 shrink-0">
                                                {{ mb_strtoupper(mb_substr($item->sku_code, 0, 3)) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('items.show', $item) }}" class="font-medium text-blue-800 hover:underline">
                                                {{ $item->name }}
                                            </a>
                                            <p class="font-mono text-xs text-slate-600">
                                                {{ $item->sku_code }}
                                                @if (! $item->is_active)
                                                    <span class="ms-1 text-red-700">(Nonaktif)</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-slate-900">{{ $item->category?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-600">Satuan: {{ $item->unit?->abbreviation ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-4 text-right font-mono text-xs tabular-nums">
                                    <p class="text-slate-600">Beli: Rp {{ number_format((float) $item->purchase_price, 0, ',', '.') }}</p>
                                    <p class="font-semibold text-slate-900">Jual: Rp {{ number_format((float) $item->selling_price, 0, ',', '.') }}</p>
                                </td>
                                <td class="px-5 py-4 text-right font-mono text-xs tabular-nums">
                                    <p class="font-semibold text-slate-900">{{ number_format($totalQty, 2, ',', '.') }} {{ $item->unit?->abbreviation }}</p>
                                    <p class="text-slate-600">Min: {{ number_format((float) $item->min_stock, 2, ',', '.') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium {{ $stockStatus['classes'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $stockStatus['dot'] }}" aria-hidden="true"></span>
                                        {{ $stockStatus['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('items.show', $item) }}" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">Detail</a>
                                        @can('items.update')
                                            <a href="{{ route('items.edit', $item) }}" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">Ubah</a>
                                        @endcan
                                        @can('items.delete')
                                            <button
                                                type="button"
                                                @click="deleteTarget = @js(route('items.destroy', $item)); deleteName = @js($item->name); $dispatch('open-modal', 'confirm-item-deletion')"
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
                @foreach ($items as $item)
                    @php
                        $stockStatus = $item->stockStatus();
                        $totalQty = $item->totalStock();
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-semibold text-blue-800">{{ $item->sku_code }}</p>
                                <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                <p class="text-xs text-slate-600">{{ $item->category?->name }} &bull; {{ $item->unit?->abbreviation }}</p>
                            </div>
                            <span class="shrink-0 inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-medium {{ $stockStatus['classes'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $stockStatus['dot'] }}" aria-hidden="true"></span>
                                {{ $stockStatus['label'] }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs font-mono tabular-nums text-slate-700">
                            <div>Beli: Rp {{ number_format((float) $item->purchase_price, 0, ',', '.') }}</div>
                            <div>Jual: Rp {{ number_format((float) $item->selling_price, 0, ',', '.') }}</div>
                            <div>Stok: {{ number_format($totalQty, 2, ',', '.') }}</div>
                            <div>Min: {{ number_format((float) $item->min_stock, 2, ',', '.') }}</div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('items.show', $item) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Detail</a>
                            @can('items.update')
                                <a href="{{ route('items.edit', $item) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Ubah</a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($items->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $items->links() }}
                </div>
            @endif
        @endif

        <x-modal name="confirm-item-deletion" focusable maxWidth="md">
            <form method="POST" :action="deleteTarget" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-lg font-semibold text-slate-900">Hapus Barang</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus barang <span class="font-semibold text-slate-900" x-text="deleteName"></span>? Barang dengan saldo stok aktif tidak dapat dihapus.
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-danger-button>Ya, Hapus Barang</x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
</x-app-layout>
