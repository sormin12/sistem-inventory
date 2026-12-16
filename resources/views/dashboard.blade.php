<x-app-layout title="Dashboard">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="font-semibold text-slate-900">Dashboard</span>
        </div>
    </x-slot>

    {{-- Focus Header & Live Workspace Filter --}}
    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="max-w-2xl">
                <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">
                    Workspace {{ $roleName }}
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    @if ($user->hasRole('Super Admin'))
                        Pantau nilai aset persediaan, tren arus masuk/keluar, stok kritis, antrean persetujuan, dan aktivitas audit sistem.
                    @elseif ($user->hasRole('Manajer'))
                        Pantau nilai aset gudang, setujui permintaan pengeluaran serta stock opname, dan evaluasi stok di bawah batas minimum.
                    @elseif ($user->hasRole('Staf Gudang'))
                        Pantau stok kritis yang perlu diproses ulang, arus stok masuk/keluar harian, serta akses cepat operasional gudang.
                    @elseif ($user->hasRole('Auditor'))
                        Tinjau ringkasan nilai aset persediaan, tren mutasi stok, daftar stok menipis, serta jejak audit secara hanya-baca.
                    @else
                        Ringkasan persediaan dan aktivitas gudang sesuai hak akses akun Anda.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @can('inbound.create')
                    <a
                        href="{{ route('inbound.create') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                    >
                        Catat Barang Masuk
                    </a>
                @endcan
                @can('outbound.create')
                    <a
                        href="{{ route('outbound.create') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                    >
                        Ajukan Barang Keluar
                    </a>
                @endcan
                @can('reports.view')
                    <a
                        href="{{ route('reports.index', ['warehouse_id' => $warehouseFilter]) }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                    >
                        Buka Laporan Stok
                    </a>
                @endcan
                @role('Super Admin')
                    <a
                        href="{{ route('users.index') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                    >
                        Kelola User & Role
                    </a>
                @endrole
            </div>
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-5 lg:col-span-4">
                <x-input-label for="warehouse_id" value="Cakupan Gudang" />
                <select
                    id="warehouse_id"
                    name="warehouse_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Gudang ({{ number_format($stats['total_warehouses']) }} aktif)</option>
                    @foreach ($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected((string) $warehouseFilter === (string) $wh->id)>
                            {{ $wh->code }} - {{ $wh->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4 lg:col-span-3">
                <x-input-label for="period" value="Periode Grafik Tren" />
                <select
                    id="period"
                    name="period"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="7" @selected($periodDays === 7)>7 Hari Terakhir</option>
                    <option value="14" @selected($periodDays === 14)>14 Hari Terakhir</option>
                    <option value="30" @selected($periodDays === 30)>30 Hari Terakhir</option>
                </select>
            </div>

            <div class="sm:col-span-3 lg:col-span-5 flex flex-wrap items-center gap-2">
                <x-primary-button>Terapkan Filter</x-primary-button>
                @if ($warehouseFilter !== '' || $periodDays !== 14)
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Asymmetric KPI Summary Row (Real Database Metrics Only) --}}
    <section aria-labelledby="ringkasan-kpi-heading" class="grid grid-cols-1 md:grid-cols-12 gap-4">
        <h2 id="ringkasan-kpi-heading" class="sr-only">Ringkasan KPI Inventory</h2>

        {{-- Focal Asset Valuation Metric --}}
        <div class="md:col-span-5 bg-white border border-slate-200 rounded-lg p-5 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-600">Total Nilai Aset Inventory (Harga Beli)</p>
                <p class="mt-2 text-2xl sm:text-3xl font-semibold text-slate-900 font-mono tabular-nums tracking-tight">
                    Rp {{ number_format($stats['total_asset_value'], 0, ',', '.') }}
                </p>
            </div>
            <p class="mt-3 text-xs text-slate-600">
                Estimasi nilai jual: <span class="font-mono font-medium text-slate-900 tabular-nums">Rp {{ number_format($stats['total_selling_value'], 0, ',', '.') }}</span>
                &bull; <span class="font-mono tabular-nums">{{ number_format($stats['stock_location_rows']) }}</span> slot lokasi berstok.
            </p>
        </div>

        {{-- SKU & Stock Volume --}}
        <div class="md:col-span-3 bg-white border border-slate-200 rounded-lg p-5 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-600">Total SKU Aktif</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_skus']) }}
                    <span class="text-sm font-normal text-slate-600 font-sans">SKU</span>
                </p>
            </div>
            <p class="mt-3 text-xs text-slate-600">
                <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($stats['in_stock_skus']) }}</span> SKU berstok fisik
                ({{ number_format($stats['total_stock_units'], 2, ',', '.') }} total unit).
            </p>
        </div>

        {{-- Period In vs Out Volume --}}
        <div class="md:col-span-2 bg-white border border-slate-200 rounded-lg p-5 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-600">Arus {{ $periodDays }} Hari</p>
                <div class="mt-2 space-y-1 font-mono text-sm tabular-nums">
                    <p class="text-blue-800 font-semibold">
                        +{{ number_format($stats['period_in_total'], 2, ',', '.') }}
                        <span class="font-sans text-xs font-normal text-slate-600">masuk</span>
                    </p>
                    <p class="text-amber-800 font-semibold">
                        -{{ number_format($stats['period_out_total'], 2, ',', '.') }}
                        <span class="font-sans text-xs font-normal text-slate-600">keluar</span>
                    </p>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-600">Dari jurnal kartu stok.</p>
        </div>

        {{-- Low Stock Alert Count --}}
        <div class="md:col-span-2 bg-white border {{ $stats['low_stock_count'] > 0 ? 'border-amber-300' : 'border-slate-200' }} rounded-lg p-5 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-600">Stok Menipis / Habis</p>
                <p class="mt-2 text-2xl font-semibold font-mono tabular-nums {{ $stats['low_stock_count'] > 0 ? 'text-amber-800' : 'text-emerald-800' }}">
                    {{ number_format($stats['low_stock_count']) }}
                </p>
            </div>
            <p class="mt-3 text-xs text-slate-600">
                <span class="font-mono font-medium text-red-800 tabular-nums">{{ number_format($stats['out_of_stock_count']) }}</span> habis (0 unit).
            </p>
        </div>
    </section>

    {{-- Role-Aware Approval Queue Banner (when applicable) --}}
    @if (($user->can('outbound.approve') || $user->can('stock_opnames.approve')) && ($stats['pending_outbound_count'] > 0 || $stats['opname_submitted_count'] > 0))
        <section class="bg-amber-50 border border-amber-200 rounded-lg p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-sm text-amber-950">
                <p class="font-semibold">Antrean Menunggu Persetujuan Anda</p>
                <p class="text-xs mt-0.5 text-amber-900">
                    Terdapat <span class="font-mono font-semibold tabular-nums">{{ number_format($stats['pending_outbound_count']) }}</span> permintaan pengeluaran stok
                    dan <span class="font-mono font-semibold tabular-nums">{{ number_format($stats['opname_submitted_count']) }}</span> sesi stock opname menunggu keputusan.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if ($user->can('outbound.approve') && $stats['pending_outbound_count'] > 0)
                    <a href="{{ route('outbound.index', ['status' => 'pending']) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 bg-white border border-amber-300 rounded-md text-xs font-semibold text-amber-950 hover:bg-amber-100">
                        Tinjau Pengeluaran Pending
                    </a>
                @endif
                @if ($user->can('stock_opnames.approve') && $stats['opname_submitted_count'] > 0)
                    <a href="{{ route('stock-opnames.index', ['status' => 'submitted']) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 bg-white border border-amber-300 rounded-md text-xs font-semibold text-amber-950 hover:bg-amber-100">
                        Tinjau Opname Diajukan
                    </a>
                @endif
            </div>
        </section>
    @endif

    {{-- Asymmetric Charts Row: Inbound vs Outbound Trend (7 cols) & Category Distribution (5 cols) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div
            class="lg:col-span-7 bg-white border border-slate-200 rounded-lg p-5"
            x-data
            x-init="window.InventoryCharts && window.InventoryCharts.renderTrend($refs.trendCanvas, @js($trendLabels), @js($trendInSeries), @js($trendOutSeries))"
        >
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Bagaimana tren arus stok masuk vs keluar dalam {{ $periodDays }} hari terakhir?
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Total kuantitas harian tercatat di kartu stok untuk periode yang dipilih.
                    </p>
                </div>
            </div>

            @if ($stats['period_in_total'] <= 0 && $stats['period_out_total'] <= 0)
                <div class="h-72 rounded-md border border-dashed border-slate-300 bg-slate-50 flex flex-col items-center justify-center p-6 text-center">
                    <p class="text-sm font-semibold text-slate-900">Belum ada pergerakan stok pada periode {{ $periodDays }} hari terakhir</p>
                    <p class="mt-1 text-xs text-slate-600 max-w-md">
                        Grafik akan terisi otomatis setelah terjadi transaksi pemasukan, pengeluaran, atau penyesuaian yang difinalisasi pada rentang tanggal ini.
                    </p>
                    @can('inbound.create')
                        <a href="{{ route('inbound.create') }}" class="mt-4 inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-xs font-medium text-slate-800 hover:bg-slate-50">
                            Catat Barang Masuk Pertama
                        </a>
                    @endcan
                </div>
            @else
                <div class="relative h-72 w-full">
                    <canvas x-ref="trendCanvas" aria-label="Grafik tren stok masuk vs keluar {{ $periodDays }} hari terakhir"></canvas>
                </div>
            @endif
        </div>

        <div
            class="lg:col-span-5 bg-white border border-slate-200 rounded-lg p-5"
            x-data
            x-init="window.InventoryCharts && window.InventoryCharts.renderCategoryDistribution($refs.catCanvas, @js($categoryLabels), @js($categoryQuantities))"
        >
            <div class="mb-4">
                <h2 class="text-base font-semibold text-slate-900">
                    Bagaimana sebaran kuantitas stok per kategori?
                </h2>
                <p class="mt-0.5 text-xs text-slate-600">
                    Delapan kategori dengan volume stok fisik tertinggi saat ini.
                </p>
            </div>

            @if (collect($categoryQuantities)->sum() <= 0)
                <div class="h-72 rounded-md border border-dashed border-slate-300 bg-slate-50 flex flex-col items-center justify-center p-6 text-center">
                    <p class="text-sm font-semibold text-slate-900">Belum ada stok per kategori yang tercatat</p>
                    <p class="mt-1 text-xs text-slate-600">
                        Tambahkan barang beserta kategori dan catat stok awal melalui transaksi masuk atau opname.
                    </p>
                </div>
            @else
                <div class="relative h-72 w-full">
                    <canvas x-ref="catCanvas" aria-label="Grafik sebaran stok per kategori barang"></canvas>
                </div>
            @endif
        </div>
    </section>

    {{-- Top 10 Low Stock Items Table --}}
    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    Barang dengan Stok Menipis atau Habis (Maksimal 10 SKU Prioritas)
                </h2>
                <p class="text-xs text-slate-600">
                    Daftar barang aktif dengan jumlah stok di bawah atau sama dengan batas minimum yang ditetapkan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('reports.view')
                    <a href="{{ route('reports.index', ['tab' => 'low_stock', 'warehouse_id' => $warehouseFilter]) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 bg-white border border-slate-300 rounded-md text-xs font-medium text-slate-800 hover:bg-slate-50">
                        Lihat di Laporan Stok Menipis
                    </a>
                @endcan
                @can('items.view')
                    <a href="{{ route('items.index', ['stock_status' => 'low_stock']) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 bg-white border border-slate-300 rounded-md text-xs font-medium text-slate-800 hover:bg-slate-50">
                        Semua Stok Kritis
                    </a>
                @endcan
            </div>
        </div>

        @if ($criticalItems->isEmpty())
            <div class="p-8 text-center">
                <h3 class="text-sm font-semibold text-slate-900">Seluruh SKU berada di atas batas minimum</h3>
                <p class="mt-1 text-xs text-slate-600">
                    @if ($stats['total_skus'] === 0)
                        Belum ada data barang aktif yang terdaftar di sistem.
                    @else
                        Tidak ada barang yang menyentuh atau berada di bawah batas `min_stock` pada cakupan ini.
                    @endif
                </p>
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">SKU &amp; Nama Barang</th>
                            <th scope="col" class="px-5 py-3.5">Kategori</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Stok Saat Ini</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Batas Min</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Kekurangan</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($criticalItems as $item)
                            @php
                                $qty = (float) $item->getAttribute('computed_stock');
                                $shortage = max(0, (float) $item->getAttribute('shortage_qty'));
                                $isEmpty = $qty <= 0;
                                $unitAbbr = $item->unit?->abbreviation ?? '';
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                    <p class="font-mono text-xs text-slate-600">{{ $item->sku_code }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $item->category?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-right font-mono font-semibold tabular-nums {{ $isEmpty ? 'text-red-800' : 'text-amber-900' }}">
                                    {{ number_format($qty, 2, ',', '.') }} {{ $unitAbbr }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums text-slate-700">
                                    {{ number_format((float) $item->min_stock, 2, ',', '.') }} {{ $unitAbbr }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums text-slate-900">
                                    {{ number_format($shortage, 2, ',', '.') }} {{ $unitAbbr }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($isEmpty)
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-700" aria-hidden="true"></span>
                                            Stok Habis
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600" aria-hidden="true"></span>
                                            Stok Kritis
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @can('inbound.create')
                                        <a href="{{ route('inbound.create') }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                            Restock
                                        </a>
                                    @elsecan('items.view')
                                        <a href="{{ route('items.show', $item) }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                            Detail
                                        </a>
                                    @elsecan('reports.view')
                                        <a href="{{ route('reports.index', ['tab' => 'low_stock', 'warehouse_id' => $warehouseFilter]) }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                            Laporan
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($criticalItems as $item)
                    @php
                        $qty = (float) $item->getAttribute('computed_stock');
                        $shortage = max(0, (float) $item->getAttribute('shortage_qty'));
                        $isEmpty = $qty <= 0;
                        $unitAbbr = $item->unit?->abbreviation ?? '';
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                <p class="font-mono text-xs text-slate-600">{{ $item->sku_code }} &bull; {{ $item->category?->name ?? '-' }}</p>
                            </div>
                            <span class="shrink-0 inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium {{ $isEmpty ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                                {{ $isEmpty ? 'Stok Habis' : 'Stok Kritis' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 font-mono text-xs tabular-nums text-slate-700">
                            <div>Stok: {{ number_format($qty, 2, ',', '.') }}</div>
                            <div>Min: {{ number_format((float) $item->min_stock, 2, ',', '.') }}</div>
                            <div>Kurang: {{ number_format($shortage, 2, ',', '.') }} {{ $unitAbbr }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Role-Specific Operational Panels (Recent Mutasi & Audit) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @if ($recentLedgers->isNotEmpty() || $user->can('stocks.view') || $user->can('reports.view'))
            <div class="{{ $user->can('audit_logs.view') ? 'lg:col-span-7' : 'lg:col-span-12' }} bg-white border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Mutasi Stok Terbaru</h2>
                        <p class="text-xs text-slate-600">Catatan kronologis langsung dari jurnal kartu stok.</p>
                    </div>
                    @can('stocks.view')
                        <a href="{{ route('stock-ledgers.index') }}" class="inline-flex items-center min-h-[44px] text-xs font-medium text-blue-700 hover:underline">
                            Lihat Kartu Stok
                        </a>
                    @elsecan('reports.view')
                        <a href="{{ route('reports.index', ['tab' => 'mutations', 'warehouse_id' => $warehouseFilter]) }}" class="inline-flex items-center min-h-[44px] text-xs font-medium text-blue-700 hover:underline">
                            Lihat Laporan Mutasi
                        </a>
                    @endcan
                </div>

                @if ($recentLedgers->isEmpty())
                    <div class="p-6 text-sm text-slate-600">
                        Belum ada catatan mutasi stok pada cakupan gudang yang dipilih.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Dokumen &amp; Waktu</th>
                                    <th scope="col" class="px-5 py-3">Barang</th>
                                    <th scope="col" class="px-5 py-3">Jenis</th>
                                    <th scope="col" class="px-5 py-3 text-right">Perubahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($recentLedgers as $ledger)
                                    @php
                                        $isIn = (float) $ledger->qty_in > 0;
                                    @endphp
                                    <tr>
                                        <td class="px-5 py-3">
                                            <p class="font-mono text-xs font-semibold text-slate-900">{{ $ledger->document_number }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ $ledger->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>
                                        </td>
                                        <td class="px-5 py-3">
                                            <p class="font-medium text-slate-900">{{ $ledger->item?->name ?? '-' }}</p>
                                            <p class="text-xs text-slate-600">{{ $ledger->warehouse?->name ?? '-' }} ({{ $ledger->location?->code ?? '-' }})</p>
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded border border-slate-200 bg-slate-50 text-slate-800">
                                                {{ $ledger->type }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right font-mono text-xs font-semibold tabular-nums {{ $isIn ? 'text-emerald-800' : 'text-red-800' }}">
                                            {{ $isIn ? '+' . number_format((float) $ledger->qty_in, 2, ',', '.') : '-' . number_format((float) $ledger->qty_out, 2, ',', '.') }}
                                            {{ $ledger->item?->unit?->abbreviation ?? '' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        @if ($user->can('audit_logs.view'))
            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-base font-semibold text-slate-900">Jejak Audit Terbaru</h2>
                    <p class="text-xs text-slate-600">Aktivitas sistem terbaru dari tabel <span class="font-mono">audit_logs</span>.</p>
                </div>

                @if ($recentAuditLogs->isEmpty())
                    <div class="p-6 text-sm text-slate-600">
                        Belum ada catatan audit. Aktivitas login, perubahan data, persetujuan, dan ekspor tercatat otomatis di sini.
                    </div>
                @else
                    <ul class="divide-y divide-slate-200">
                        @foreach ($recentAuditLogs as $log)
                            <li class="px-5 py-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">
                                        {{ $log->action }}
                                    </span>
                                    <span class="text-xs text-slate-600 font-mono tabular-nums">
                                        {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                    </span>
                                </div>
                                <p class="mt-1.5 text-slate-800">
                                    <span class="font-medium">{{ $log->user?->name ?? 'Sistem' }}</span>
                                    pada modul <span class="font-mono text-xs">{{ $log->module }}</span>
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </section>
</x-app-layout>
