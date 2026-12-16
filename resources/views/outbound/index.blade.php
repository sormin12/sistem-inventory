<x-app-layout title="Barang Keluar">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Barang Keluar</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Barang Keluar (Stock Out)</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalCount) }}</span> permintaan &bull;
                <span class="font-mono font-medium text-amber-800 tabular-nums">{{ number_format($pendingCount) }}</span> menunggu persetujuan Manajer.
            </p>
        </div>

        @can('outbound.create')
            <a
                href="{{ route('outbound.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Ajukan Barang Keluar
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('outbound.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <x-input-label for="search" value="Cari Dokumen / Tujuan" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="No. dokumen atau tujuan pengiriman"
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="warehouse_id" value="Gudang Sumber" />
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

            <div class="md:col-span-3">
                <x-input-label for="status" value="Status Alur" />
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Status</option>
                    <option value="pending" @selected($statusFilter === 'pending')>Menunggu Persetujuan</option>
                    <option value="approved" @selected($statusFilter === 'approved')>Disetujui</option>
                    <option value="partial" @selected($statusFilter === 'partial')>Diproses Sebagian</option>
                    <option value="completed" @selected($statusFilter === 'completed')>Selesai</option>
                    <option value="rejected" @selected($statusFilter === 'rejected')>Ditolak</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Filter</x-primary-button>
                @if ($search !== '' || $warehouseFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('outbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @if ($transactions->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $warehouseFilter !== '' || $statusFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada permintaan yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Tidak ditemukan dokumen barang keluar sesuai filter yang dipilih.</p>
                    <div class="mt-5">
                        <a href="{{ route('outbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                            Tampilkan Semua Dokumen
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada permintaan barang keluar</h2>
                    <p class="mt-1 text-sm text-slate-600">Ajukan permintaan pengeluaran barang untuk disetujui Manajer dan diproses oleh Staf Gudang.</p>
                    @can('outbound.create')
                        <div class="mt-5">
                            <a href="{{ route('outbound.create') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md">
                                Ajukan Barang Keluar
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
                            <th scope="col" class="px-5 py-3.5">Tujuan</th>
                            <th scope="col" class="px-5 py-3.5">Gudang</th>
                            <th scope="col" class="px-5 py-3.5">Pemohon / Approver</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($transactions as $trx)
                            @php
                                $badgeClasses = match ($trx->status) {
                                    'approved' => 'border-blue-200 bg-blue-50 text-blue-900',
                                    'partial' => 'border-amber-200 bg-amber-50 text-amber-900',
                                    'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                    'rejected' => 'border-red-200 bg-red-50 text-red-900',
                                    default => 'border-slate-300 bg-slate-100 text-slate-800',
                                };
                                $statusLabel = match ($trx->status) {
                                    'approved' => 'Disetujui',
                                    'partial' => 'Sebagian',
                                    'completed' => 'Selesai',
                                    'rejected' => 'Ditolak',
                                    default => 'Menunggu',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <a href="{{ route('outbound.show', $trx) }}" class="font-mono font-semibold text-blue-800 hover:underline">
                                        {{ $trx->document_number }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-600 font-mono">
                                        {{ $trx->date?->format('d M Y') }} &bull; {{ number_format($trx->items_count) }} item
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-slate-900">{{ $trx->destination }}</td>
                                <td class="px-5 py-4 text-slate-800">{{ $trx->warehouse?->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-xs text-slate-700">
                                    <p>Pemohon: <span class="font-medium text-slate-900">{{ $trx->requester?->name ?? '-' }}</span></p>
                                    @if ($trx->approver)
                                        <p class="text-slate-600">Approver: {{ $trx->approver->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $badgeClasses }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('outbound.show', $trx) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                        Detail &amp; Proses
                                    </a>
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
                            'approved' => 'border-blue-200 bg-blue-50 text-blue-900',
                            'partial' => 'border-amber-200 bg-amber-50 text-amber-900',
                            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                            'rejected' => 'border-red-200 bg-red-50 text-red-900',
                            default => 'border-slate-300 bg-slate-100 text-slate-800',
                        };
                        $statusLabel = match ($trx->status) {
                            'approved' => 'Disetujui',
                            'partial' => 'Sebagian',
                            'completed' => 'Selesai',
                            'rejected' => 'Ditolak',
                            default => 'Menunggu',
                        };
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('outbound.show', $trx) }}" class="font-mono text-sm font-semibold text-blue-800 hover:underline">
                                    {{ $trx->document_number }}
                                </a>
                                <p class="text-xs text-slate-600 font-mono">{{ $trx->date?->format('d M Y') }}</p>
                            </div>
                            <span class="shrink-0 inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium {{ $badgeClasses }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-700 space-y-1">
                            <p>Tujuan: <span class="font-medium text-slate-900">{{ $trx->destination }}</span></p>
                            <p>Gudang: <span class="font-medium text-slate-900">{{ $trx->warehouse?->name ?? '-' }}</span></p>
                            <p>Pemohon: <span class="font-medium text-slate-900">{{ $trx->requester?->name ?? '-' }}</span></p>
                        </div>
                        <a href="{{ route('outbound.show', $trx) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">
                            Detail &amp; Proses
                        </a>
                    </div>
                @endforeach
            </div>

            @if ($transactions->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
