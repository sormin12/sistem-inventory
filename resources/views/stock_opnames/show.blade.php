<x-app-layout :title="'Stock Opname ' . $opname->document_number">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('stock-opnames.index') }}" class="text-slate-600 hover:text-slate-900">Stock Opname</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900 font-mono">{{ $opname->document_number }}</span>
        </nav>
    </x-slot>

    @php
        $badgeClasses = match ($opname->status) {
            'submitted' => 'border-amber-200 bg-amber-50 text-amber-900',
            'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            default => 'border-slate-300 bg-slate-100 text-slate-800',
        };
        $statusLabel = match ($opname->status) {
            'submitted' => 'Menunggu Approval Manajer',
            'approved' => 'Disetujui & Stok Disesuaikan',
            default => 'Draft (Hitung Fisik)',
        };
        $canEditDraft = $opname->status === 'draft' && auth()->user()?->can('stock_opnames.update');
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-semibold font-mono text-slate-900">{{ $opname->document_number }}</h1>
                <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $badgeClasses }}">
                    {{ $statusLabel }}
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-600">
                Tanggal {{ $opname->opname_date?->format('d M Y') }} &bull; Dibuat oleh {{ $opname->creator?->name ?? '-' }}.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('stock-opnames.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">
                Kembali
            </a>

            @if ($opname->status === 'draft')
                @can('stock_opnames.update')
                    <button
                        type="button"
                        x-data
                        @click="$dispatch('open-modal', 'confirm-delete-opname')"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-red-50 border border-red-200 rounded-md text-sm font-medium text-red-800 hover:bg-red-100"
                    >
                        Hapus Draft
                    </button>
                @endcan

                @can('stock_opnames.submit')
                    <form method="POST" action="{{ route('stock-opnames.submit', $opname) }}">
                        @csrf
                        <x-primary-button>Ajukan Persetujuan Manajer</x-primary-button>
                    </form>
                @endcan
            @elseif ($opname->status === 'submitted')
                @can('stock_opnames.approve')
                    <button
                        type="button"
                        x-data
                        @click="$dispatch('open-modal', 'confirm-approve-opname')"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-md text-sm font-medium"
                    >
                        Setujui &amp; Sesuaikan Stok
                    </button>
                @endcan
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
            <p class="font-semibold">Periksa kembali data stock opname:</p>
            <ul class="mt-2 list-disc list-inside space-y-1 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 text-sm">
            <div>
                <dt class="text-xs font-medium text-slate-500">Gudang</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $opname->warehouse?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Filter Lokasi / Kategori</dt>
                <dd class="mt-1 text-slate-800">
                    {{ $opname->location?->code ?? 'Semua rak' }} / {{ $opname->category?->name ?? 'Semua kategori' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Approver</dt>
                <dd class="mt-1 text-slate-900">
                    {{ $opname->approver?->name ?? 'Belum disetujui' }}
                    @if ($opname->approved_at)
                        <span class="block font-mono text-xs text-slate-500">{{ $opname->approved_at->format('d M Y H:i') }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Catatan Sesi</dt>
                <dd class="mt-1 text-slate-800">{{ $opname->notes ?: '-' }}</dd>
            </div>
        </dl>
    </section>

    @if ($canEditDraft)
        <form method="POST" action="{{ route('stock-opnames.update', $opname) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Lembar Hitung Fisik</h2>
                        <p class="text-xs text-slate-600">Isi jumlah fisik aktual per rak. Jika terdapat selisih terhadap stok sistem, alasan selisih wajib diisi sebelum diajukan.</p>
                    </div>
                    <x-primary-button>Simpan Hitung Fisik</x-primary-button>
                </div>

                @if ($opname->items->isEmpty())
                    <div class="p-6 text-sm text-slate-600">
                        Belum ada baris stok pada snapshot awal. Gunakan formulir di bawah untuk menambahkan barang dan lokasi secara manual.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                                <tr>
                                    <th scope="col" class="px-5 py-3.5">Barang (SKU)</th>
                                    <th scope="col" class="px-5 py-3.5">Lokasi</th>
                                    <th scope="col" class="px-5 py-3.5 text-right">Stok Sistem</th>
                                    <th scope="col" class="px-5 py-3.5 text-right">Stok Fisik</th>
                                    <th scope="col" class="px-5 py-3.5 text-right">Selisih</th>
                                    <th scope="col" class="px-5 py-3.5">Alasan Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($opname->items as $line)
                                    @php
                                        $systemQty = (float) $line->system_qty;
                                        $initialPhysical = old(
                                            "items.{$line->id}.physical_qty",
                                            $line->physical_qty !== null ? rtrim(rtrim(number_format((float) $line->physical_qty, 2, '.', ''), '0'), '.') : ''
                                        );
                                        $initialReason = old("items.{$line->id}.reason", $line->reason ?? '');
                                        $unitAbbr = $line->item?->unit?->abbreviation ?? '';
                                    @endphp
                                    <tr
                                        x-data="{
                                            sys: {{ $systemQty }},
                                            phys: @js((string) $initialPhysical),
                                            get diff() {
                                                if (this.phys === '' || this.phys === null) {
                                                    return 0;
                                                }
                                                return Math.round((Number(this.phys) - this.sys) * 100) / 100;
                                            }
                                        }"
                                    >
                                        <td class="px-5 py-3.5">
                                            <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                                            <p class="font-mono text-xs text-slate-600">{{ $line->item?->sku_code ?? '-' }}</p>
                                        </td>
                                        <td class="px-5 py-3.5 font-mono text-xs text-slate-800">{{ $line->location?->code ?? '-' }}</td>
                                        <td class="px-5 py-3.5 text-right font-mono tabular-nums text-slate-900">
                                            {{ number_format($systemQty, 2, ',', '.') }} {{ $unitAbbr }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                name="items[{{ $line->id }}][physical_qty]"
                                                x-model="phys"
                                                aria-label="Stok fisik {{ $line->item?->name }}"
                                                class="min-h-[44px] w-32 rounded-md border-slate-300 bg-white text-right font-mono text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                            />
                                        </td>
                                        <td class="px-5 py-3.5 text-right font-mono tabular-nums font-semibold">
                                            <span
                                                :class="diff > 0 ? 'text-emerald-800' : (diff < 0 ? 'text-red-800' : 'text-slate-600')"
                                                x-text="(diff > 0 ? '+' : '') + diff.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"
                                            ></span>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <input
                                                type="text"
                                                maxlength="500"
                                                name="items[{{ $line->id }}][reason]"
                                                value="{{ $initialReason }}"
                                                placeholder="Wajib diisi bila ada selisih"
                                                class="min-h-[44px] w-full min-w-[200px] rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                            />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Tambah Barang Temuan / Belum Masuk Snapshot</h3>
                    <p class="text-xs text-slate-600">Opsional: tambahkan barang di gudang ini apabila ditemukan secara fisik tetapi belum terdaftar di snapshot sesi.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    <div class="md:col-span-5">
                        <x-input-label for="add_item_id" value="Barang" />
                        <select
                            id="add_item_id"
                            name="add_item_id"
                            class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        >
                            <option value="">Pilih barang tambahan (opsional)...</option>
                            @foreach ($activeItems as $item)
                                <option value="{{ $item->id }}" @selected((string) old('add_item_id') === (string) $item->id)>
                                    {{ $item->sku_code }} - {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-5">
                        <x-input-label for="add_location_id" value="Lokasi Rak" />
                        <select
                            id="add_location_id"
                            name="add_location_id"
                            class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        >
                            <option value="">Pilih lokasi rak...</option>
                            @foreach ($warehouseLocations as $loc)
                                <option value="{{ $loc->id }}" @selected((string) old('add_location_id') === (string) $loc->id)>
                                    {{ $loc->code }}{{ $loc->rack_zone ? ' - ' . $loc->rack_zone : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <x-primary-button class="w-full">Simpan Perubahan</x-primary-button>
                    </div>
                </div>
            </section>
        </form>
    @else
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-semibold text-slate-900">Hasil Penghitungan Fisik &amp; Selisih</h2>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">SKU &amp; Nama Barang</th>
                            <th scope="col" class="px-5 py-3.5">Lokasi</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Stok Sistem</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Stok Fisik</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Selisih</th>
                            <th scope="col" class="px-5 py-3.5">Alasan Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($opname->items as $line)
                            @php
                                $diff = (float) ($line->difference_qty ?? 0);
                                $diffClass = $diff > 0 ? 'text-emerald-800 font-semibold' : ($diff < 0 ? 'text-red-800 font-semibold' : 'text-slate-600');
                                $unitAbbr = $line->item?->unit?->abbreviation ?? '';
                            @endphp
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                                    <p class="font-mono text-xs text-slate-600">{{ $line->item?->sku_code ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-slate-800">{{ $line->location?->code ?? '-' }}</td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums text-slate-900">
                                    {{ number_format((float) $line->system_qty, 2, ',', '.') }} {{ $unitAbbr }}
                                </td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums text-slate-900 font-semibold">
                                    {{ $line->physical_qty !== null ? number_format((float) $line->physical_qty, 2, ',', '.') . ' ' . $unitAbbr : '-' }}
                                </td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums {{ $diffClass }}">
                                    {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-slate-700">{{ $line->reason ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($opname->items as $line)
                    @php
                        $diff = (float) ($line->difference_qty ?? 0);
                    @endphp
                    <div class="p-4 space-y-1.5 text-sm">
                        <p class="font-medium text-slate-900">{{ $line->item?->name ?? '-' }}</p>
                        <p class="font-mono text-xs text-slate-600">Lokasi: {{ $line->location?->code ?? '-' }}</p>
                        <div class="grid grid-cols-3 gap-2 font-mono text-xs tabular-nums pt-1">
                            <div>Sistem: {{ number_format((float) $line->system_qty, 2, ',', '.') }}</div>
                            <div>Fisik: {{ $line->physical_qty !== null ? number_format((float) $line->physical_qty, 2, ',', '.') : '-' }}</div>
                            <div class="font-semibold">Selisih: {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 2, ',', '.') }}</div>
                        </div>
                        @if ($line->reason)
                            <p class="text-xs text-slate-600">Alasan: {{ $line->reason }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($opname->stockLedgers->isNotEmpty())
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-semibold text-slate-900">Jurnal Penyesuaian Kartu Stok (ADJUSTMENT)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Barang</th>
                            <th scope="col" class="px-5 py-3">Lokasi</th>
                            <th scope="col" class="px-5 py-3 text-right">Masuk</th>
                            <th scope="col" class="px-5 py-3 text-right">Keluar</th>
                            <th scope="col" class="px-5 py-3 text-right">Saldo Akhir Lokasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($opname->stockLedgers as $ledger)
                            <tr>
                                <td class="px-5 py-3 text-slate-900">
                                    {{ $ledger->item?->name ?? '-' }}
                                    <span class="font-mono text-xs text-slate-500 block">{{ $ledger->item?->sku_code ?? '' }}</span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $ledger->location?->code ?? '-' }}</td>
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

    @if ($opname->status === 'draft')
        @can('stock_opnames.update')
            <x-modal name="confirm-delete-opname" focusable maxWidth="md">
                <form method="POST" action="{{ route('stock-opnames.destroy', $opname) }}" class="p-6">
                    @csrf
                    @method('DELETE')
                    <h2 class="text-lg font-semibold text-slate-900">Hapus Draft Stock Opname</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Sesi draft <span class="font-mono font-semibold text-slate-900">{{ $opname->document_number }}</span> akan dihapus permanen. Lanjutkan?
                    </p>
                    <div class="mt-6 flex flex-wrap justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                        <x-danger-button>Ya, Hapus Draft</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    @elseif ($opname->status === 'submitted')
        @can('stock_opnames.approve')
            <x-modal name="confirm-approve-opname" focusable maxWidth="md">
                <form method="POST" action="{{ route('stock-opnames.approve', $opname) }}" class="p-6">
                    @csrf
                    <h2 class="text-lg font-semibold text-slate-900">Setujui Stock Opname &amp; Sesuaikan Stok</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Seluruh selisih pada dokumen <span class="font-mono font-semibold text-slate-900">{{ $opname->document_number }}</span> akan diterapkan ke saldo lokasi dan dicatat sebagai mutasi <span class="font-mono font-semibold">ADJUSTMENT</span> di kartu stok.
                    </p>
                    <div class="mt-6 flex flex-wrap justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                        <x-primary-button>Ya, Setujui &amp; Sesuaikan</x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endcan
    @endif
</x-app-layout>
