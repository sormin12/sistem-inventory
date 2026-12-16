<x-app-layout :title="'Transfer Stok ' . $transfer->document_number">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('transfers.index') }}" class="text-slate-600 hover:text-slate-900">Transfer Stok</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900 font-mono">{{ $transfer->document_number }}</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold font-mono text-slate-900">{{ $transfer->document_number }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Diproses pada {{ $transfer->date?->format('d M Y') }} oleh {{ $transfer->creator?->name ?? '-' }}.
            </p>
        </div>

        <a href="{{ route('transfers.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
            Kembali ke Daftar
        </a>
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-5 text-sm">
            <div>
                <dt class="text-xs font-medium text-slate-500">Gudang Asal</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $transfer->fromWarehouse?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Gudang Tujuan</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $transfer->toWarehouse?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Catatan</dt>
                <dd class="mt-1 text-slate-800">{{ $transfer->notes ?: '-' }}</dd>
            </div>
        </dl>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Barang yang Dipindahkan</h2>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">SKU &amp; Nama Barang</th>
                        <th scope="col" class="px-5 py-3.5">Lokasi Asal</th>
                        <th scope="col" class="px-5 py-3.5">Lokasi Tujuan</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Jumlah</th>
                        <th scope="col" class="px-5 py-3.5">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @foreach ($transfer->items as $line)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                                <p class="font-mono text-xs text-slate-600">{{ $line->item?->sku_code ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-800">{{ $line->fromLocation?->code ?? '-' }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-800">{{ $line->toLocation?->code ?? '-' }}</td>
                            <td class="px-5 py-4 text-right font-mono font-semibold tabular-nums text-slate-900">
                                {{ number_format((float) $line->quantity, 2, ',', '.') }} {{ $line->item?->unit?->abbreviation ?? '' }}
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $line->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="md:hidden divide-y divide-slate-200">
            @foreach ($transfer->items as $line)
                <div class="p-4 space-y-1.5 text-sm">
                    <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                    <p class="font-mono text-xs text-slate-600">{{ $line->fromLocation?->code ?? '-' }} ke {{ $line->toLocation?->code ?? '-' }}</p>
                    <p class="font-mono text-sm font-semibold tabular-nums text-slate-900">
                        {{ number_format((float) $line->quantity, 2, ',', '.') }} {{ $line->item?->unit?->abbreviation ?? '' }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    @if ($transfer->stockLedgers->isNotEmpty())
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-semibold text-slate-900">Jurnal Kartu Stok (Keluar Asal &amp; Masuk Tujuan)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Barang</th>
                            <th scope="col" class="px-5 py-3">Gudang / Lokasi</th>
                            <th scope="col" class="px-5 py-3 text-right">Masuk</th>
                            <th scope="col" class="px-5 py-3 text-right">Keluar</th>
                            <th scope="col" class="px-5 py-3 text-right">Saldo Akhir Lokasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($transfer->stockLedgers as $ledger)
                            <tr>
                                <td class="px-5 py-3 text-slate-900">
                                    {{ $ledger->item?->name ?? '-' }}
                                    <span class="font-mono text-xs text-slate-500 block">{{ $ledger->item?->sku_code ?? '' }}</span>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-800">
                                    {{ $ledger->warehouse?->name ?? '-' }}
                                    <span class="font-mono text-slate-600 block">{{ $ledger->location?->code ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums text-emerald-800 font-semibold">
                                    {{ (float) $ledger->qty_in > 0 ? '+' . number_format((float) $ledger->qty_in, 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums text-red-800 font-semibold">
                                    {{ (float) $ledger->qty_out > 0 ? '-' . number_format((float) $ledger->qty_out, 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-900">
                                    {{ number_format((float) $ledger->balance_after, 2, ',', '.') }} {{ $ledger->item?->unit?->abbreviation ?? '' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-app-layout>
