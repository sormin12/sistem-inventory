<x-app-layout title="Laporan Stok & Mutasi">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Laporan Inventori</span>
        </nav>
    </x-slot>

    @php
        $tab = $filters['tab'];
        $usesDateRange = in_array($tab, ['mutations', 'inbound', 'outbound'], true);
        $exportBaseParams = array_filter($filters, fn ($v) => $v !== '');
    @endphp

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">{{ $report['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Menampilkan <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($report['summary']['row_count'] ?? 0) }}</span> baris data terfilter untuk analisis persediaan dan ekspor dokumen.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            @can('reports.export')
                <a
                    href="{{ route('reports.export', array_merge($exportBaseParams, ['format' => 'pdf'])) }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Export PDF
                </a>
                <a
                    href="{{ route('reports.export', array_merge($exportBaseParams, ['format' => 'xlsx'])) }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Export Excel (.xlsx)
                </a>
                <a
                    href="{{ route('reports.export', array_merge($exportBaseParams, ['format' => 'csv'])) }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Export CSV
                </a>
            @endcan
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
            >
                Cetak
            </button>
        </div>
    </div>

    {{-- Report Type Tabs --}}
    <nav aria-label="Jenis Laporan" class="bg-white border border-slate-200 rounded-lg p-1.5 flex flex-wrap gap-1.5 print:hidden">
        @foreach ($tabs as $tabKey => $tabLabel)
            @php
                $isActive = $tab === $tabKey;
                $tabParams = array_merge(array_filter($filters, fn ($v) => $v !== ''), ['tab' => $tabKey]);
            @endphp
            <a
                href="{{ route('reports.index', $tabParams) }}"
                @if ($isActive) aria-current="page" @endif
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-md text-sm font-medium transition-colors duration-150 {{ $isActive ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}"
            >
                {{ $tabLabel }}
            </a>
        @endforeach
    </nav>

    {{-- Filter Controls --}}
    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5 print:hidden">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <input type="hidden" name="tab" value="{{ $tab }}" />

            @if ($usesDateRange)
                <div class="md:col-span-2">
                    <x-input-label for="date_from" value="Dari Tanggal" />
                    <x-text-input id="date_from" name="date_from" type="date" class="mt-1.5 block w-full font-mono" :value="$filters['date_from']" />
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="date_to" value="Sampai Tanggal" />
                    <x-text-input id="date_to" name="date_to" type="date" class="mt-1.5 block w-full font-mono" :value="$filters['date_to']" />
                </div>
            @endif

            <div class="md:col-span-2">
                <x-input-label for="warehouse_id" value="Gudang" />
                <select id="warehouse_id" name="warehouse_id" class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected((string) $filters['warehouse_id'] === (string) $wh->id)>
                            {{ $wh->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <x-input-label for="category_id" value="Kategori" />
                <select id="category_id" name="category_id" class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <x-input-label for="item_id" value="Barang (SKU)" />
                <select id="item_id" name="item_id" class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700">
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) $filters['item_id'] === (string) $item->id)>
                            {{ $item->sku_code }} - {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($tab === 'inbound')
                <div class="md:col-span-2">
                    <x-input-label for="supplier_id" value="Supplier" />
                    <select id="supplier_id" name="supplier_id" class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700">
                        <option value="">Semua Supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) $filters['supplier_id'] === (string) $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @elseif ($tab === 'mutations')
                <div class="md:col-span-2">
                    <x-input-label for="movement_type" value="Jenis Mutasi" />
                    <select id="movement_type" name="movement_type" class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700">
                        <option value="">Semua Mutasi</option>
                        <option value="IN" @selected($filters['movement_type'] === 'IN')>IN (Masuk)</option>
                        <option value="OUT" @selected($filters['movement_type'] === 'OUT')>OUT (Keluar)</option>
                        <option value="TRANSFER" @selected($filters['movement_type'] === 'TRANSFER')>TRANSFER</option>
                        <option value="ADJUSTMENT" @selected($filters['movement_type'] === 'ADJUSTMENT')>ADJUSTMENT</option>
                    </select>
                </div>
            @elseif ($tab === 'outbound')
                <div class="md:col-span-2">
                    <x-input-label for="status" value="Status Dokumen" />
                    <select id="status" name="status" class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700">
                        <option value="">Semua Status</option>
                        <option value="pending" @selected($filters['status'] === 'pending')>Menunggu Persetujuan</option>
                        <option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option>
                        <option value="partial" @selected($filters['status'] === 'partial')>Sebagian</option>
                        <option value="completed" @selected($filters['status'] === 'completed')>Selesai</option>
                        <option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option>
                    </select>
                </div>
            @endif

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Tampilkan</x-primary-button>
                <a href="{{ route('reports.index', ['tab' => $tab]) }}" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </section>

    {{-- Summary Strip --}}
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @if ($tab === 'stock_summary')
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Nilai Aset (Terfilter)</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    Rp {{ number_format($report['summary']['total_asset_value'], 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Kuantitas Stok</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    {{ number_format($report['summary']['total_qty'], 2, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Jumlah Baris Lokasi</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    {{ number_format($report['summary']['row_count']) }}
                </p>
            </div>
        @elseif ($tab === 'mutations')
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Kuantitas Masuk</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-emerald-800">
                    +{{ number_format($report['summary']['total_in'], 2, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Kuantitas Keluar</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-red-800">
                    -{{ number_format($report['summary']['total_out'], 2, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Baris Mutasi</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    {{ number_format($report['summary']['row_count']) }}
                </p>
            </div>
        @elseif ($tab === 'inbound')
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Estimasi Nilai Masuk</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    Rp {{ number_format($report['summary']['total_value'], 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Kuantitas Masuk</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    {{ number_format($report['summary']['total_qty'], 2, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Baris Penerimaan</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    {{ number_format($report['summary']['row_count']) }}
                </p>
            </div>
        @elseif ($tab === 'outbound')
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Diminta</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    {{ number_format($report['summary']['total_requested'], 2, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Total Sudah Dikeluarkan</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-emerald-800">
                    {{ number_format($report['summary']['total_fulfilled'], 2, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Baris Pengeluaran</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    {{ number_format($report['summary']['row_count']) }}
                </p>
            </div>
        @else
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">SKU Perlu Perhatian</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-amber-800">
                    {{ number_format($report['summary']['row_count']) }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">SKU Habis (0 Unit)</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-red-800">
                    {{ number_format($report['summary']['out_of_stock_count']) }}
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-lg p-4">
                <p class="text-xs font-medium text-slate-600">Estimasi Biaya Restock</p>
                <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-slate-900">
                    Rp {{ number_format($report['summary']['total_restock_cost'], 0, ',', '.') }}
                </p>
            </div>
        @endif
    </section>

    {{-- Report Table & Responsive Mobile Cards --}}
    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @php $rows = $report['rows']; @endphp

        @if ($rows->isEmpty())
            <div class="p-8 text-center">
                <h2 class="text-base font-semibold text-slate-900">Belum ada data untuk filter laporan ini</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Ubah rentang tanggal atau reset filter gudang/kategori untuk melihat data laporan yang tersedia.
                </p>
                <div class="mt-5">
                    <a href="{{ route('reports.index', ['tab' => $tab]) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                        Reset Filter Laporan
                    </a>
                </div>
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            @foreach ($report['headings'] as $heading)
                                <th scope="col" class="px-4 py-3.5 whitespace-nowrap">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @if ($tab === 'stock_summary')
                            @foreach ($rows as $row)
                                @php
                                    $qty = round((float) $row->quantity, 2);
                                    $price = round((float) ($row->item?->purchase_price ?? 0), 2);
                                    $value = round($qty * $price, 2);
                                @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-900">{{ $row->item?->sku_code ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $row->item?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $row->item?->category?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $row->warehouse?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $row->location?->code ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-slate-900">{{ number_format($qty, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $row->item?->unit?->abbreviation ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-600">{{ number_format((float) ($row->item?->min_stock ?? 0), 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-700">Rp {{ number_format($price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-slate-900">Rp {{ number_format($value, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @elseif ($tab === 'mutations')
                            @foreach ($rows as $l)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700 whitespace-nowrap">{{ $l->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">{{ $l->document_number }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $l->type }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $l->item?->sku_code ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $l->item?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $l->warehouse?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $l->location?->code ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-emerald-800 font-semibold">{{ (float) $l->qty_in > 0 ? '+' . number_format((float) $l->qty_in, 2, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-red-800 font-semibold">{{ (float) $l->qty_out > 0 ? '-' . number_format((float) $l->qty_out, 2, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums font-semibold text-slate-900">{{ number_format((float) $l->balance_after, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $l->item?->unit?->abbreviation ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $l->creator?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        @elseif ($tab === 'inbound')
                            @foreach ($rows as $line)
                                @php
                                    $qty = round((float) $line->quantity, 2);
                                    $value = round($qty * (float) ($line->item?->purchase_price ?? 0), 2);
                                @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $line->inboundTransaction?->date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">{{ $line->inboundTransaction?->document_number ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ strtoupper((string) ($line->inboundTransaction?->status ?? '-')) }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $line->inboundTransaction?->supplier?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $line->inboundTransaction?->warehouse?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $line->location?->code ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $line->item?->sku_code ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-emerald-800">{{ number_format($qty, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $line->item?->unit?->abbreviation ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-900">Rp {{ number_format($value, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @elseif ($tab === 'outbound')
                            @foreach ($rows as $line)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $line->outboundTransaction?->date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">{{ $line->outboundTransaction?->document_number ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ strtoupper((string) ($line->outboundTransaction?->status ?? '-')) }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $line->outboundTransaction?->destination ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $line->outboundTransaction?->warehouse?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $line->location?->code ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $line->item?->sku_code ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-900">{{ number_format((float) $line->requested_qty, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-emerald-800">{{ number_format((float) $line->fulfilled_qty, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $line->item?->unit?->abbreviation ?? '-' }}</td>
                                </tr>
                            @endforeach
                        @else
                            @foreach ($rows as $item)
                                @php
                                    $qty = (float) $item->getAttribute('computed_stock');
                                    $shortage = (float) $item->getAttribute('shortage_qty');
                                    $cost = (float) $item->getAttribute('restock_cost');
                                    $isEmpty = $qty <= 0;
                                @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item->sku_code }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $item->category?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums {{ $isEmpty ? 'text-red-800' : 'text-amber-900' }}">{{ number_format($qty, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-700">{{ number_format((float) $item->min_stock, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-slate-900">{{ number_format($shortage, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $item->unit?->abbreviation ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium {{ $isEmpty ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                                            {{ $isEmpty ? 'Stok Habis' : 'Stok Kritis' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-900">Rp {{ number_format($cost, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($rows as $idx => $row)
                    <div class="p-4 space-y-1.5 text-xs">
                        @if ($tab === 'stock_summary')
                            <p class="font-medium text-sm text-slate-900">{{ $row->item?->name ?? '-' }}</p>
                            <p class="font-mono text-slate-600">{{ $row->item?->sku_code ?? '-' }} &bull; {{ $row->warehouse?->name ?? '-' }} ({{ $row->location?->code ?? '-' }})</p>
                            <p class="font-mono font-semibold text-slate-900">
                                Stok: {{ number_format((float) $row->quantity, 2, ',', '.') }} {{ $row->item?->unit?->abbreviation ?? '' }} &bull;
                                Nilai: Rp {{ number_format((float) $row->quantity * (float) ($row->item?->purchase_price ?? 0), 0, ',', '.') }}
                            </p>
                        @elseif ($tab === 'mutations')
                            <p class="font-mono font-semibold text-slate-900">{{ $row->document_number }} ({{ $row->type }})</p>
                            <p class="text-sm font-medium text-slate-900">{{ $row->item?->name ?? '-' }}</p>
                            <p class="font-mono text-slate-700">
                                Masuk: {{ number_format((float) $row->qty_in, 2, ',', '.') }} &bull;
                                Keluar: {{ number_format((float) $row->qty_out, 2, ',', '.') }} &bull;
                                Saldo: {{ number_format((float) $row->balance_after, 2, ',', '.') }}
                            </p>
                        @elseif ($tab === 'inbound')
                            <p class="font-mono font-semibold text-slate-900">{{ $row->inboundTransaction?->document_number ?? '-' }} ({{ $row->inboundTransaction?->date?->format('d/m/Y') }})</p>
                            <p class="text-sm font-medium text-slate-900">{{ $row->item?->name ?? '-' }}</p>
                            <p class="font-mono text-slate-700">Jumlah: {{ number_format((float) $row->quantity, 2, ',', '.') }} {{ $row->item?->unit?->abbreviation ?? '' }} &bull; {{ $row->inboundTransaction?->supplier?->name ?? '-' }}</p>
                        @elseif ($tab === 'outbound')
                            <p class="font-mono font-semibold text-slate-900">{{ $row->outboundTransaction?->document_number ?? '-' }} ({{ $row->outboundTransaction?->date?->format('d/m/Y') }})</p>
                            <p class="text-sm font-medium text-slate-900">{{ $row->item?->name ?? '-' }}</p>
                            <p class="font-mono text-slate-700">Diminta: {{ number_format((float) $row->requested_qty, 2, ',', '.') }} &bull; Keluar: {{ number_format((float) $row->fulfilled_qty, 2, ',', '.') }}</p>
                        @else
                            <p class="text-sm font-medium text-slate-900">{{ $row->name }}</p>
                            <p class="font-mono text-slate-600">{{ $row->sku_code }} &bull; {{ $row->category?->name ?? '-' }}</p>
                            <p class="font-mono font-semibold text-slate-900">
                                Stok: {{ number_format((float) $row->getAttribute('computed_stock'), 2, ',', '.') }} / Min: {{ number_format((float) $row->min_stock, 2, ',', '.') }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($rows->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50 print:hidden">
                    {{ $rows->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
