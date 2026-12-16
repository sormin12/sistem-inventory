<x-app-layout title="Transfer Stok">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Transfer Stok</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Transfer Stok Antar Gudang / Rak</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalCount) }}</span> dokumen mutasi perpindahan stok antar lokasi.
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
        <form method="GET" action="{{ route('transfers.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <x-input-label for="search" value="Cari No. Dokumen" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full font-mono"
                    :value="$search"
                    placeholder="Contoh: TRF/..."
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="from_warehouse_id" value="Gudang Asal" />
                <select
                    id="from_warehouse_id"
                    name="from_warehouse_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Gudang Asal</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) $fromFilter === (string) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <x-input-label for="to_warehouse_id" value="Gudang Tujuan" />
                <select
                    id="to_warehouse_id"
                    name="to_warehouse_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Gudang Tujuan</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) $toFilter === (string) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Filter</x-primary-button>
                @if ($search !== '' || $fromFilter !== '' || $toFilter !== '')
                    <a href="{{ route('transfers.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @if ($transfers->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $fromFilter !== '' || $toFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada dokumen transfer yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Tidak ditemukan mutasi transfer stok sesuai filter yang dipilih.</p>
                    <div class="mt-5">
                        <a href="{{ route('transfers.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                            Tampilkan Semua Transfer
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada dokumen transfer stok</h2>
                    <p class="mt-1 text-sm text-slate-600">Pindahkan stok antar gudang atau antar rak secara atomik tanpa mengubah total stok perusahaan.</p>
                    @can('stocks.transfer')
                        <div class="mt-5">
                            <a href="{{ route('transfers.create') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md">
                                Buat Transfer Stok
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
                            <th scope="col" class="px-5 py-3.5">Gudang Asal</th>
                            <th scope="col" class="px-5 py-3.5">Gudang Tujuan</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Baris Barang</th>
                            <th scope="col" class="px-5 py-3.5">Petugas</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($transfers as $transfer)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <a href="{{ route('transfers.show', $transfer) }}" class="font-mono font-semibold text-blue-800 hover:underline">
                                        {{ $transfer->document_number }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-600 font-mono">{{ $transfer->date?->format('d M Y') }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-900">{{ $transfer->fromWarehouse?->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-slate-900">{{ $transfer->toWarehouse?->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums text-slate-900">
                                    {{ number_format($transfer->items_count) }} item
                                </td>
                                <td class="px-5 py-4 text-slate-700">{{ $transfer->creator?->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('transfers.show', $transfer) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($transfers as $transfer)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('transfers.show', $transfer) }}" class="font-mono text-sm font-semibold text-blue-800 hover:underline">
                                    {{ $transfer->document_number }}
                                </a>
                                <p class="text-xs text-slate-600 font-mono">{{ $transfer->date?->format('d M Y') }}</p>
                            </div>
                            <span class="font-mono text-xs font-medium text-slate-700">{{ number_format($transfer->items_count) }} item</span>
                        </div>
                        <div class="text-xs text-slate-700 space-y-1">
                            <p>Asal: <span class="font-medium text-slate-900">{{ $transfer->fromWarehouse?->name ?? '-' }}</span></p>
                            <p>Tujuan: <span class="font-medium text-slate-900">{{ $transfer->toWarehouse?->name ?? '-' }}</span></p>
                        </div>
                        <a href="{{ route('transfers.show', $transfer) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Detail</a>
                    </div>
                @endforeach
            </div>

            @if ($transfers->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $transfers->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
