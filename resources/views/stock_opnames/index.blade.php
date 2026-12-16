<x-app-layout title="Stock Opname">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Stock Opname</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Stock Opname &amp; Penyesuaian Stok</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalCount) }}</span> sesi penghitungan fisik persediaan.
            </p>
        </div>

        @can('stock_opnames.create')
            <a
                href="{{ route('stock-opnames.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Buat Sesi Stock Opname
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('stock-opnames.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <x-input-label for="search" value="Cari No. Dokumen" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full font-mono"
                    :value="$search"
                    placeholder="Contoh: OPN/..."
                />
            </div>

            <div class="md:col-span-3">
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

            <div class="md:col-span-3">
                <x-input-label for="status" value="Status Sesi" />
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Status</option>
                    <option value="draft" @selected($statusFilter === 'draft')>Draft (Hitung Fisik)</option>
                    <option value="submitted" @selected($statusFilter === 'submitted')>Diajukan ke Manajer</option>
                    <option value="approved" @selected($statusFilter === 'approved')>Disetujui &amp; Disesuaikan</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Filter</x-primary-button>
                @if ($search !== '' || $warehouseFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('stock-opnames.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @if ($opnames->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $warehouseFilter !== '' || $statusFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada sesi opname yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Tidak ditemukan dokumen stock opname sesuai filter yang dipilih.</p>
                    <div class="mt-5">
                        <a href="{{ route('stock-opnames.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                            Tampilkan Semua Sesi
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada sesi stock opname</h2>
                    <p class="mt-1 text-sm text-slate-600">Buat sesi opname untuk membandingkan stok sistem dengan hasil hitung fisik rak gudang.</p>
                    @can('stock_opnames.create')
                        <div class="mt-5">
                            <a href="{{ route('stock-opnames.create') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md">
                                Buat Sesi Stock Opname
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
                            <th scope="col" class="px-5 py-3.5">Cakupan Gudang / Lokasi / Kategori</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Baris Snapshot</th>
                            <th scope="col" class="px-5 py-3.5">Petugas / Approver</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($opnames as $opname)
                            @php
                                $badgeClasses = match ($opname->status) {
                                    'submitted' => 'border-amber-200 bg-amber-50 text-amber-900',
                                    'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                    default => 'border-slate-300 bg-slate-100 text-slate-800',
                                };
                                $statusLabel = match ($opname->status) {
                                    'submitted' => 'Menunggu Approval',
                                    'approved' => 'Disetujui',
                                    default => 'Draft',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <a href="{{ route('stock-opnames.show', $opname) }}" class="font-mono font-semibold text-blue-800 hover:underline">
                                        {{ $opname->document_number }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-600 font-mono">{{ $opname->opname_date?->format('d M Y') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-900">{{ $opname->warehouse?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-600">
                                        Lokasi: {{ $opname->location?->code ?? 'Semua rak' }} &bull;
                                        Kategori: {{ $opname->category?->name ?? 'Semua kategori' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums text-slate-900">
                                    {{ number_format($opname->items_count) }} baris
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-700">
                                    <p>Dibuat: <span class="font-medium text-slate-900">{{ $opname->creator?->name ?? '-' }}</span></p>
                                    @if ($opname->approver)
                                        <p class="text-slate-600">Approver: {{ $opname->approver->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $badgeClasses }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('stock-opnames.show', $opname) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                        Buka Sesi
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($opnames as $opname)
                    @php
                        $badgeClasses = match ($opname->status) {
                            'submitted' => 'border-amber-200 bg-amber-50 text-amber-900',
                            'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                            default => 'border-slate-300 bg-slate-100 text-slate-800',
                        };
                        $statusLabel = match ($opname->status) {
                            'submitted' => 'Menunggu Approval',
                            'approved' => 'Disetujui',
                            default => 'Draft',
                        };
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('stock-opnames.show', $opname) }}" class="font-mono text-sm font-semibold text-blue-800 hover:underline">
                                    {{ $opname->document_number }}
                                </a>
                                <p class="text-xs text-slate-600 font-mono">{{ $opname->opname_date?->format('d M Y') }}</p>
                            </div>
                            <span class="shrink-0 inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium {{ $badgeClasses }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-700 space-y-1">
                            <p>Gudang: <span class="font-medium text-slate-900">{{ $opname->warehouse?->name ?? '-' }}</span></p>
                            <p>Snapshot: <span class="font-mono font-medium text-slate-900">{{ number_format($opname->items_count) }} baris</span></p>
                        </div>
                        <a href="{{ route('stock-opnames.show', $opname) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">
                            Buka Sesi
                        </a>
                    </div>
                @endforeach
            </div>

            @if ($opnames->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $opnames->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
