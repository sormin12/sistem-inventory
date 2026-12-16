<x-app-layout :title="'Barang Masuk ' . $inbound->document_number">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('inbound.index') }}" class="text-slate-600 hover:text-slate-900">Barang Masuk</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900 font-mono">{{ $inbound->document_number }}</span>
        </nav>
    </x-slot>

    @php
        $badgeClasses = match ($inbound->status) {
            'final' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'reversed' => 'border-red-200 bg-red-50 text-red-900',
            default => 'border-slate-300 bg-slate-100 text-slate-800',
        };
        $statusLabel = match ($inbound->status) {
            'final' => 'Final (Stok Tercatat)',
            'reversed' => 'Dibatalkan (Reversed)',
            default => 'Draft',
        };
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-semibold font-mono text-slate-900">{{ $inbound->document_number }}</h1>
                <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $badgeClasses }}">
                    {{ $statusLabel }}
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-600">
                Dicatat pada {{ $inbound->date?->format('d M Y') }} oleh {{ $inbound->creator?->name ?? '-' }}.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('inbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                Kembali
            </a>

            @if ($inbound->status === 'draft')
                @can('inbound.update')
                    <a href="{{ route('inbound.edit', $inbound) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                        Ubah Draft
                    </a>
                    <button
                        type="button"
                        x-data
                        @click="$dispatch('open-modal', 'confirm-delete-inbound')"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-red-50 border border-red-200 rounded-md text-sm font-medium text-red-800 hover:bg-red-100"
                    >
                        Hapus Draft
                    </button>
                @endcan

                @can('inbound.finalize')
                    <form method="POST" action="{{ route('inbound.finalize', $inbound) }}">
                        @csrf
                        <x-primary-button>Finalisasi Stok</x-primary-button>
                    </form>
                @endcan
            @elseif ($inbound->status === 'final' && ! $inbound->reversed_from_id)
                @can('inbound.reverse')
                    <button
                        type="button"
                        x-data
                        @click="$dispatch('open-modal', 'confirm-reverse-inbound')"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-red-700 hover:bg-red-800 text-white rounded-md text-sm font-medium"
                    >
                        Batalkan dengan Reversal
                    </button>
                @endcan
            @endif
        </div>
    </div>

    @if ($inbound->reversedFrom)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            Dokumen ini merupakan transaksi pembalik (reversal) atas dokumen
            <a href="{{ route('inbound.show', $inbound->reversedFrom) }}" class="font-mono font-semibold underline">
                {{ $inbound->reversedFrom->document_number }}
            </a>.
        </div>
    @endif

    @if ($inbound->reversals->isNotEmpty())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-950">
            Dokumen ini telah dibatalkan oleh transaksi pembalik:
            @foreach ($inbound->reversals as $reversal)
                <a href="{{ route('inbound.show', $reversal) }}" class="font-mono font-semibold underline ms-1">
                    {{ $reversal->document_number }}
                </a>
            @endforeach
        </div>
    @endif

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 text-sm">
            <div>
                <dt class="text-xs font-medium text-slate-500">Supplier</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $inbound->supplier?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Gudang Tujuan</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $inbound->warehouse?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">No. Surat Jalan / Referensi</dt>
                <dd class="mt-1 font-mono text-slate-900">{{ $inbound->reference_no ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Catatan</dt>
                <dd class="mt-1 text-slate-800">{{ $inbound->notes ?: '-' }}</dd>
            </div>
        </dl>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Daftar Barang Diterima</h2>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">SKU &amp; Nama Barang</th>
                        <th scope="col" class="px-5 py-3.5">Lokasi Rak / Bin</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Jumlah</th>
                        <th scope="col" class="px-5 py-3.5">Catatan Baris</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @foreach ($inbound->items as $line)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                                <p class="font-mono text-xs text-slate-600">{{ $line->item?->sku_code ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-800">
                                {{ $line->location?->code ?? '-' }}
                                @if ($line->location?->rack_zone)
                                    ({{ $line->location->rack_zone }})
                                @endif
                            </td>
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
            @foreach ($inbound->items as $line)
                <div class="p-4 space-y-1.5 text-sm">
                    <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                    <p class="font-mono text-xs text-slate-600">SKU: {{ $line->item?->sku_code ?? '-' }} &bull; Lokasi: {{ $line->location?->code ?? '-' }}</p>
                    <p class="font-mono text-sm font-semibold text-slate-900 tabular-nums">
                        Jumlah: {{ number_format((float) $line->quantity, 2, ',', '.') }} {{ $line->item?->unit?->abbreviation ?? '' }}
                    </p>
                    @if ($line->notes)
                        <p class="text-xs text-slate-600">Catatan: {{ $line->notes }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    @if ($inbound->stockLedgers->isNotEmpty())
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-semibold text-slate-900">Jurnal Kartu Stok Terkait</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Barang</th>
                            <th scope="col" class="px-5 py-3">Lokasi</th>
                            <th scope="col" class="px-5 py-3">Jenis</th>
                            <th scope="col" class="px-5 py-3 text-right">Masuk</th>
                            <th scope="col" class="px-5 py-3 text-right">Keluar</th>
                            <th scope="col" class="px-5 py-3 text-right">Saldo Akhir Lokasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($inbound->stockLedgers as $ledger)
                            <tr>
                                <td class="px-5 py-3 text-slate-900">
                                    {{ $ledger->item?->name ?? '-' }}
                                    <span class="font-mono text-xs text-slate-500 block">{{ $ledger->item?->sku_code ?? '' }}</span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $ledger->location?->code ?? '-' }}</td>
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-800">{{ $ledger->type }}</td>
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

    @if ($inbound->status === 'draft')
        @can('inbound.update')
            <x-modal name="confirm-delete-inbound" focusable maxWidth="md">
                <form method="POST" action="{{ route('inbound.destroy', $inbound) }}" class="p-6">
                    @csrf
                    @method('DELETE')
                    <h2 class="text-lg font-semibold text-slate-900">Hapus Draft Barang Masuk</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Draft <span class="font-mono font-semibold text-slate-900">{{ $inbound->document_number }}</span> akan dihapus permanen. Lanjutkan?
                    </p>
                    <div class="mt-6 flex flex-wrap justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                        <x-danger-button>Ya, Hapus Draft</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    @elseif ($inbound->status === 'final' && ! $inbound->reversed_from_id)
        @can('inbound.reverse')
            <x-modal name="confirm-reverse-inbound" focusable maxWidth="md">
                <form method="POST" action="{{ route('inbound.reverse', $inbound) }}" class="p-6">
                    @csrf
                    <h2 class="text-lg font-semibold text-slate-900">Batalkan Transaksi (Reversal)</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Sistem akan membuat dokumen pembalik <span class="font-mono font-semibold text-slate-900">REV-...</span> untuk mengurangi kembali stok pada lokasi terkait. Pastikan stok lokasi mencukupi sebelum melanjutkan.
                    </p>
                    <div class="mt-6 flex flex-wrap justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                        <x-danger-button>Ya, Buat Reversal</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    @endif
</x-app-layout>
