<x-app-layout title="Barang Masuk">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Barang Masuk</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Barang Masuk (Stock In)</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalCount) }}</span> dokumen penerimaan barang dari supplier.
            </p>
        </div>

        @can('inbound.create')
            <a
                href="{{ route('inbound.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Catat Barang Masuk
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('inbound.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-3">
                <x-input-label for="search" value="Cari Dokumen" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="No. dokumen atau surat jalan"
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="warehouse_id" value="Gudang Tujuan" />
                <select
                    id="warehouse_id"
                    name="warehouse_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) $warehouseFilter === (string) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <x-input-label for="supplier_id" value="Supplier" />
                <select
                    id="supplier_id"
                    name="supplier_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $supplierFilter === (string) $supplier->id)>
                            {{ $supplier->name }}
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
                    <option value="">Semua Status</option>
                    <option value="draft" @selected($statusFilter === 'draft')>Draft</option>
                    <option value="final" @selected($statusFilter === 'final')>Final</option>
                    <option value="reversed" @selected($statusFilter === 'reversed')>Dibatalkan (Reversed)</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Filter</x-primary-button>
                @if ($search !== '' || $warehouseFilter !== '' || $supplierFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('inbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section
        class="bg-white border border-slate-200 rounded-lg overflow-hidden"
        x-data="{ deleteTarget: null, deleteDoc: '' }"
    >
        @if ($transactions->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $warehouseFilter !== '' || $supplierFilter !== '' || $statusFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada dokumen barang masuk yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Tidak ditemukan transaksi barang masuk sesuai filter pencarian yang dipilih.</p>
                    <div class="mt-5">
                        <a href="{{ route('inbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                            Tampilkan Semua Dokumen
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada transaksi barang masuk</h2>
                    <p class="mt-1 text-sm text-slate-600">Catat penerimaan barang dari supplier untuk menambah saldo stok di gudang tujuan.</p>
                    @can('inbound.create')
                        <div class="mt-5">
                            <a href="{{ route('inbound.create') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md">
                                Catat Barang Masuk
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
                            <th scope="col" class="px-5 py-3.5">No. Dokumen &amp; Tanggal</th>
                            <th scope="col" class="px-5 py-3.5">Supplier</th>
                            <th scope="col" class="px-5 py-3.5">Gudang Tujuan</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Jumlah Baris</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($transactions as $trx)
                            @php
                                $badgeClasses = match ($trx->status) {
                                    'final' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                    'reversed' => 'border-red-200 bg-red-50 text-red-900',
                                    default => 'border-slate-300 bg-slate-100 text-slate-800',
                                };
                                $statusLabel = match ($trx->status) {
                                    'final' => 'Final',
                                    'reversed' => 'Dibatalkan',
                                    default => 'Draft',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <a href="{{ route('inbound.show', $trx) }}" class="font-mono font-semibold text-blue-800 hover:underline">
                                        {{ $trx->document_number }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-600 font-mono">
                                        {{ $trx->date?->format('d M Y') }}
                                        @if ($trx->reference_no)
                                            &bull; Ref: {{ $trx->reference_no }}
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-slate-900">
                                    {{ $trx->supplier?->name ?? '-' }}
                                </td>
                                <td class="px-5 py-4 text-slate-800">
                                    {{ $trx->warehouse?->name ?? '-' }}
                                </td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums text-slate-900">
                                    {{ number_format($trx->items_count) }} item
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $badgeClasses }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('inbound.show', $trx) }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                            Detail
                                        </a>
                                        @if ($trx->status === 'draft')
                                            @can('inbound.update')
                                                <a href="{{ route('inbound.edit', $trx) }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                                    Ubah
                                                </a>
                                                <button
                                                    type="button"
                                                    @click="deleteTarget = @js(route('inbound.destroy', $trx)); deleteDoc = @js($trx->document_number); $dispatch('open-modal', 'confirm-inbound-deletion')"
                                                    class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-800 hover:bg-red-100"
                                                >
                                                    Hapus
                                                </button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($transactions as $trx)
                    @php
                        $badgeClasses = match ($trx->status) {
                            'final' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                            'reversed' => 'border-red-200 bg-red-50 text-red-900',
                            default => 'border-slate-300 bg-slate-100 text-slate-800',
                        };
                        $statusLabel = match ($trx->status) {
                            'final' => 'Final',
                            'reversed' => 'Dibatalkan',
                            default => 'Draft',
                        };
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('inbound.show', $trx) }}" class="font-mono text-sm font-semibold text-blue-800 hover:underline">
                                    {{ $trx->document_number }}
                                </a>
                                <p class="text-xs text-slate-600 font-mono">{{ $trx->date?->format('d M Y') }}</p>
                            </div>
                            <span class="shrink-0 inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium {{ $badgeClasses }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-700 space-y-1">
                            <p>Supplier: <span class="font-medium text-slate-900">{{ $trx->supplier?->name ?? '-' }}</span></p>
                            <p>Gudang: <span class="font-medium text-slate-900">{{ $trx->warehouse?->name ?? '-' }}</span></p>
                            <p>Baris Barang: <span class="font-mono font-medium text-slate-900">{{ number_format($trx->items_count) }} item</span></p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('inbound.show', $trx) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Detail</a>
                            @if ($trx->status === 'draft')
                                @can('inbound.update')
                                    <a href="{{ route('inbound.edit', $trx) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Ubah</a>
                                @endcan
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($transactions->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif

        <x-modal name="confirm-inbound-deletion" focusable maxWidth="md">
            <form method="POST" :action="deleteTarget" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-lg font-semibold text-slate-900">Hapus Draft Barang Masuk</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus draft <span class="font-mono font-semibold text-slate-900" x-text="deleteDoc"></span>? Data baris pada draft ini akan terhapus permanen.
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-danger-button>Ya, Hapus Draft</x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
</x-app-layout>
