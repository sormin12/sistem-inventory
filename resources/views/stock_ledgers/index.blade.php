<x-app-layout title="Kartu Stok & Riwayat Mutasi">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Kartu Stok</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Kartu Stok &amp; Riwayat Mutasi</h1>
            <p class="mt-1 text-sm text-slate-600">
                Jurnal kronologis bersifat append-only dengan total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalCount) }}</span> entri mutasi.
            </p>
        </div>

        @can('stocks.transfer')
            <a
                href="{{ route('transfers.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Buat Transfer Stok
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('stock-ledgers.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-3">
                <x-input-label for="search" value="Cari No. Dokumen" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full font-mono"
                    :value="$search"
                    placeholder="IN/..., OUT/..., TRF/..., OPN/..."
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="item_id" value="Barang" />
                <select
                    id="item_id"
                    name="item_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) $itemFilter === (string) $item->id)>
                            {{ $item->sku_code }} - {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <x-input-label for="warehouse_id" value="Gudang" />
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
                <x-input-label for="type" value="Jenis Mutasi" />
                <select
                    id="type"
                    name="type"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Jenis</option>
                    <option value="IN" @selected($typeFilter === 'IN')>IN (Masuk)</option>
                    <option value="OUT" @selected($typeFilter === 'OUT')>OUT (Keluar)</option>
                    <option value="TRANSFER" @selected($typeFilter === 'TRANSFER')>TRANSFER</option>
                    <option value="ADJUSTMENT" @selected($typeFilter === 'ADJUSTMENT')>ADJUSTMENT (Opname)</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Filter</x-primary-button>
                @if ($search !== '' || $itemFilter !== '' || $warehouseFilter !== '' || $typeFilter !== '')
                    <a href="{{ route('stock-ledgers.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @if ($ledgers->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $itemFilter !== '' || $warehouseFilter !== '' || $typeFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada riwayat mutasi yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Ubah filter pencarian untuk melihat catatan kartu stok lainnya.</p>
                    <div class="mt-5">
                        <a href="{{ route('stock-ledgers.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                            Tampilkan Semua Mutasi
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada catatan mutasi stok</h2>
                    <p class="mt-1 text-sm text-slate-600">Catatan akan muncul otomatis saat barang masuk difinalisasi, barang keluar diproses, transfer stok, atau stock opname disetujui.</p>
                @endif
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Waktu &amp; Dokumen</th>
                            <th scope="col" class="px-5 py-3.5">Barang</th>
                            <th scope="col" class="px-5 py-3.5">Gudang &amp; Lokasi</th>
                            <th scope="col" class="px-5 py-3.5">Jenis</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Masuk</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Keluar</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Saldo Akhir</th>
                            <th scope="col" class="px-5 py-3.5">Petugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($ledgers as $ledger)
                            @php
                                $typeBadge = match ($ledger->type) {
                                    'IN' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                    'OUT' => 'border-red-200 bg-red-50 text-red-900',
                                    'TRANSFER' => 'border-blue-200 bg-blue-50 text-blue-900',
                                    default => 'border-amber-200 bg-amber-50 text-amber-900',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <p class="font-mono text-xs font-semibold text-slate-900">{{ $ledger->document_number }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $ledger->created_at?->format('d M Y H:i') }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $ledger->item?->name ?? '-' }}</p>
                                    <p class="font-mono text-xs text-slate-600">{{ $ledger->item?->sku_code ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <p class="text-slate-900">{{ $ledger->warehouse?->name ?? '-' }}</p>
                                    <p class="font-mono text-slate-600">{{ $ledger->location?->code ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded border px-2 py-0.5 font-mono text-xs font-medium {{ $typeBadge }}">
                                        {{ $ledger->type }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums text-emerald-800 font-semibold">
                                    {{ (float) $ledger->qty_in > 0 ? '+' . number_format((float) $ledger->qty_in, 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums text-red-800 font-semibold">
                                    {{ (float) $ledger->qty_out > 0 ? '-' . number_format((float) $ledger->qty_out, 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums font-semibold text-slate-900">
                                    {{ number_format((float) $ledger->balance_after, 2, ',', '.') }} {{ $ledger->item?->unit?->abbreviation ?? '' }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-700">{{ $ledger->creator?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($ledgers as $ledger)
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-mono font-semibold text-slate-900">{{ $ledger->document_number }}</p>
                                <p class="font-mono text-slate-500">{{ $ledger->created_at?->format('d M Y H:i') }}</p>
                            </div>
                            <span class="font-mono font-semibold px-2 py-0.5 rounded border border-slate-200 bg-slate-50 text-slate-800">{{ $ledger->type }}</span>
                        </div>
                        <p class="text-sm font-medium text-slate-900">{{ $ledger->item?->name ?? '-' }} ({{ $ledger->location?->code ?? '-' }})</p>
                        <div class="grid grid-cols-3 gap-2 font-mono tabular-nums">
                            <div class="text-emerald-800">Masuk: {{ number_format((float) $ledger->qty_in, 2, ',', '.') }}</div>
                            <div class="text-red-800">Keluar: {{ number_format((float) $ledger->qty_out, 2, ',', '.') }}</div>
                            <div class="font-semibold text-slate-900">Saldo: {{ number_format((float) $ledger->balance_after, 2, ',', '.') }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($ledgers->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $ledgers->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
