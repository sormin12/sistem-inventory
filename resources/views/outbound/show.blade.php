<x-app-layout :title="'Barang Keluar ' . $outbound->document_number">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('outbound.index') }}" class="text-slate-600 hover:text-slate-900">Barang Keluar</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900 font-mono">{{ $outbound->document_number }}</span>
        </nav>
    </x-slot>

    @php
        $badgeClasses = match ($outbound->status) {
            'approved' => 'border-blue-200 bg-blue-50 text-blue-900',
            'partial' => 'border-amber-200 bg-amber-50 text-amber-900',
            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'rejected' => 'border-red-200 bg-red-50 text-red-900',
            default => 'border-slate-300 bg-slate-100 text-slate-800',
        };
        $statusLabel = match ($outbound->status) {
            'approved' => 'Disetujui (Siap Diproses)',
            'partial' => 'Diproses Sebagian',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => 'Menunggu Persetujuan',
        };
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-semibold font-mono text-slate-900">{{ $outbound->document_number }}</h1>
                <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $badgeClasses }}">
                    {{ $statusLabel }}
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-600">
                Diajukan pada {{ $outbound->date?->format('d M Y') }} oleh {{ $outbound->requester?->name ?? '-' }}.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('outbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                Kembali
            </a>

            @if ($outbound->status === 'pending')
                @can('outbound.approve')
                    <form method="POST" action="{{ route('outbound.approve', $outbound) }}">
                        @csrf
                        <x-primary-button>Setujui Permintaan</x-primary-button>
                    </form>

                    <button
                        type="button"
                        x-data
                        @click="$dispatch('open-modal', 'reject-outbound-modal')"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-red-700 hover:bg-red-800 text-white rounded-md text-sm font-medium"
                    >
                        Tolak Permintaan
                    </button>
                @endcan

                @can('outbound.update')
                    <button
                        type="button"
                        x-data
                        @click="$dispatch('open-modal', 'confirm-delete-outbound')"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-red-50 border border-red-200 rounded-md text-sm font-medium text-red-800 hover:bg-red-100"
                    >
                        Hapus Permintaan
                    </button>
                @endcan
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
            <p class="font-semibold">Aksi gagal diproses:</p>
            <ul class="mt-2 list-disc list-inside space-y-1 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($outbound->status === 'rejected' && $outbound->rejection_reason)
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-950">
            <p class="font-semibold">Alasan Penolakan ({{ $outbound->approver?->name ?? 'Manajer' }}):</p>
            <p class="mt-1">{{ $outbound->rejection_reason }}</p>
        </div>
    @endif

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 text-sm">
            <div>
                <dt class="text-xs font-medium text-slate-500">Tujuan Pengeluaran</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $outbound->destination }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Gudang Sumber</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $outbound->warehouse?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Approver</dt>
                <dd class="mt-1 text-slate-900">
                    {{ $outbound->approver?->name ?? 'Belum diputuskan' }}
                    @if ($outbound->approved_at)
                        <span class="block font-mono text-xs text-slate-500">{{ $outbound->approved_at->format('d M Y H:i') }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Catatan</dt>
                <dd class="mt-1 text-slate-800">{{ $outbound->notes ?: '-' }}</dd>
            </div>
        </dl>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Rincian Barang Diminta &amp; Pemenuhan</h2>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">SKU &amp; Nama Barang</th>
                        <th scope="col" class="px-5 py-3.5">Lokasi Preferensi</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Diminta</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Sudah Keluar</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Sisa</th>
                        <th scope="col" class="px-5 py-3.5">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @foreach ($outbound->items as $line)
                        @php
                            $remaining = max(0, (float) $line->requested_qty - (float) $line->fulfilled_qty);
                            $unitAbbr = $line->item?->unit?->abbreviation ?? '';
                        @endphp
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                                <p class="font-mono text-xs text-slate-600">{{ $line->item?->sku_code ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-800">
                                {{ $line->location?->code ?? 'Semua rak gudang' }}
                            </td>
                            <td class="px-5 py-4 text-right font-mono tabular-nums text-slate-900">
                                {{ number_format((float) $line->requested_qty, 2, ',', '.') }} {{ $unitAbbr }}
                            </td>
                            <td class="px-5 py-4 text-right font-mono tabular-nums text-emerald-800 font-semibold">
                                {{ number_format((float) $line->fulfilled_qty, 2, ',', '.') }} {{ $unitAbbr }}
                            </td>
                            <td class="px-5 py-4 text-right font-mono tabular-nums {{ $remaining > 0 ? 'text-amber-800 font-semibold' : 'text-slate-600' }}">
                                {{ number_format($remaining, 2, ',', '.') }} {{ $unitAbbr }}
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $line->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="md:hidden divide-y divide-slate-200">
            @foreach ($outbound->items as $line)
                @php
                    $remaining = max(0, (float) $line->requested_qty - (float) $line->fulfilled_qty);
                    $unitAbbr = $line->item?->unit?->abbreviation ?? '';
                @endphp
                <div class="p-4 space-y-1.5 text-sm">
                    <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                    <p class="font-mono text-xs text-slate-600">SKU: {{ $line->item?->sku_code ?? '-' }} &bull; Rak: {{ $line->location?->code ?? 'Semua' }}</p>
                    <div class="grid grid-cols-3 gap-2 pt-1 font-mono text-xs tabular-nums">
                        <div>Minta: {{ number_format((float) $line->requested_qty, 2, ',', '.') }}</div>
                        <div class="text-emerald-800">Keluar: {{ number_format((float) $line->fulfilled_qty, 2, ',', '.') }}</div>
                        <div class="font-semibold">Sisa: {{ number_format($remaining, 2, ',', '.') }} {{ $unitAbbr }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @if (in_array($outbound->status, ['approved', 'partial'], true))
        @can('outbound.process')
            <section class="bg-white border border-blue-200 rounded-lg p-5 sm:p-6">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Proses Pengeluaran Fisik Barang</h2>
                    <p class="mt-1 text-xs text-slate-600">
                        Pilih lokasi rak/bin pengambilan dan isi jumlah yang dikeluarkan saat ini (dapat diproses bertahap/parsial hingga selesai).
                    </p>
                </div>

                <form method="POST" action="{{ route('outbound.process', $outbound) }}" class="mt-5 space-y-4">
                    @csrf

                    @foreach ($outbound->items as $line)
                        @php
                            $remaining = max(0, (float) $line->requested_qty - (float) $line->fulfilled_qty);
                            $suggestions = $suggestedStocks->get($line->item_id, collect());
                            $defaultLocationId = old("items.{$line->id}.location_id", $line->location_id ?? $suggestions->first()?->location_id ?? '');
                            $defaultQty = old("items.{$line->id}.issue_qty", $remaining > 0 ? rtrim(rtrim(number_format($remaining, 2, '.', ''), '0'), '.') : '0');
                            $unitAbbr = $line->item?->unit?->abbreviation ?? '';
                        @endphp

                        @if ($remaining > 0)
                            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div>
                                        <p class="font-medium text-slate-900">
                                            {{ $line->item?->name ?? '-' }}
                                            <span class="font-mono text-xs text-slate-600 ms-1">({{ $line->item?->sku_code ?? '-' }})</span>
                                        </p>
                                        <p class="text-xs text-slate-600 font-mono">
                                            Sisa belum dikeluarkan: <span class="font-semibold text-slate-900">{{ number_format($remaining, 2, ',', '.') }} {{ $unitAbbr }}</span>
                                        </p>
                                    </div>

                                    @if ($suggestions->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($suggestions as $stock)
                                                <span class="inline-flex items-center rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-mono text-xs text-emerald-900">
                                                    {{ $stock->location?->code ?? '-' }}: {{ number_format((float) $stock->quantity, 2, ',', '.') }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="inline-flex items-center rounded border border-red-200 bg-red-50 px-2 py-0.5 text-xs text-red-800">
                                            Tidak ada stok tersedia di gudang ini
                                        </span>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="pick_loc_{{ $line->id }}" class="block text-xs font-medium text-slate-700">Lokasi Rak Pengambilan</label>
                                        <select
                                            id="pick_loc_{{ $line->id }}"
                                            name="items[{{ $line->id }}][location_id]"
                                            class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                        >
                                            <option value="">Pilih lokasi rak...</option>
                                            @foreach ($warehouseLocations as $loc)
                                                @php
                                                    $locStock = $suggestions->firstWhere('location_id', $loc->id);
                                                @endphp
                                                <option value="{{ $loc->id }}" @selected((string) $defaultLocationId === (string) $loc->id)>
                                                    {{ $loc->code }}{{ $loc->rack_zone ? ' - ' . $loc->rack_zone : '' }}
                                                    (Stok: {{ number_format((float) ($locStock?->quantity ?? 0), 2, ',', '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="issue_qty_{{ $line->id }}" class="block text-xs font-medium text-slate-700">
                                            Jumlah Dikeluarkan Sekarang ({{ $unitAbbr }})
                                        </label>
                                        <input
                                            id="issue_qty_{{ $line->id }}"
                                            name="items[{{ $line->id }}][issue_qty]"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="{{ number_format($remaining, 2, '.', '') }}"
                                            value="{{ $defaultQty }}"
                                            class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white font-mono text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                        />
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <div class="flex justify-end pt-2">
                        <x-primary-button>Proses Pengeluaran Barang</x-primary-button>
                    </div>
                </form>
            </section>
        @endcan
    @endif

    @if ($outbound->stockLedgers->isNotEmpty())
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
                            <th scope="col" class="px-5 py-3 text-right">Keluar</th>
                            <th scope="col" class="px-5 py-3 text-right">Saldo Akhir Lokasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($outbound->stockLedgers as $ledger)
                            <tr>
                                <td class="px-5 py-3 text-slate-900">
                                    {{ $ledger->item?->name ?? '-' }}
                                    <span class="font-mono text-xs text-slate-500 block">{{ $ledger->item?->sku_code ?? '' }}</span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $ledger->location?->code ?? '-' }}</td>
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-800">{{ $ledger->type }}</td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums text-red-800 font-semibold">
                                    -{{ number_format((float) $ledger->qty_out, 2, ',', '.') }}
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

    @if ($outbound->status === 'pending')
        @can('outbound.approve')
            <x-modal name="reject-outbound-modal" focusable maxWidth="md">
                <form method="POST" action="{{ route('outbound.reject', $outbound) }}" class="p-6">
                    @csrf
                    <h2 class="text-lg font-semibold text-slate-900">Tolak Permintaan Barang Keluar</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Masukkan alasan penolakan untuk dokumen <span class="font-mono font-semibold text-slate-900">{{ $outbound->document_number }}</span>.
                    </p>
                    <div class="mt-4">
                        <x-input-label for="rejection_reason" value="Alasan Penolakan" />
                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            rows="3"
                            required
                            maxlength="1000"
                            placeholder="Contoh: Stok dialokasikan untuk pesanan prioritas atau jumlah melebihi kuota divisi."
                            class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        >{{ old('rejection_reason') }}</textarea>
                    </div>
                    <div class="mt-6 flex flex-wrap justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                        <x-danger-button>Tolak Permintaan</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan

        @can('outbound.update')
            <x-modal name="confirm-delete-outbound" focusable maxWidth="md">
                <form method="POST" action="{{ route('outbound.destroy', $outbound) }}" class="p-6">
                    @csrf
                    @method('DELETE')
                    <h2 class="text-lg font-semibold text-slate-900">Hapus Permintaan Pending</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Permintaan <span class="font-mono font-semibold text-slate-900">{{ $outbound->document_number }}</span> akan dihapus permanen. Lanjutkan?
                    </p>
                    <div class="mt-6 flex flex-wrap justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                        <x-danger-button>Ya, Hapus Permintaan</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    @endif
</x-app-layout>
