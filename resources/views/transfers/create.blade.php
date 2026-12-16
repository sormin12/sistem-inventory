@php
    $defaultRows = old('items');
    if (! is_array($defaultRows)) {
        $defaultRows = [
            [
                'item_id' => '',
                'from_location_id' => '',
                'to_location_id' => '',
                'quantity' => '1',
                'notes' => '',
            ],
        ];
    }

    $locationOptions = $locations->map(fn ($loc) => [
        'id' => (string) $loc->id,
        'warehouse_id' => (string) $loc->warehouse_id,
        'label' => trim($loc->code . ($loc->rack_zone ? ' - ' . $loc->rack_zone : '')),
    ])->values()->all();

    $itemOptions = $items->map(fn ($item) => [
        'id' => (string) $item->id,
        'label' => $item->sku_code . ' - ' . $item->name,
        'unit' => $item->unit?->abbreviation ?? '',
    ])->values()->all();

    $stockRows = $stocks->map(fn ($s) => [
        'item_id' => (string) $s->item_id,
        'location_id' => (string) $s->location_id,
        'quantity' => (float) $s->quantity,
    ])->values()->all();
@endphp

<x-app-layout title="Buat Transfer Stok">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('transfers.index') }}" class="text-slate-600 hover:text-slate-900">Transfer Stok</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Catat Baru</span>
        </nav>
    </x-slot>

    <div>
        <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Buat Transfer Stok</h1>
        <p class="mt-1 text-sm text-slate-600">Pemindahan stok antar gudang atau antar rak diproses atomik dengan penguncian saldo lokasi asal dan tujuan.</p>
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                <p class="font-semibold">Periksa kembali input transfer stok:</p>
                <ul class="mt-2 list-disc list-inside space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('transfers.store') }}"
            class="space-y-6"
            x-data="{
                fromWarehouseId: @js((string) old('from_warehouse_id', '')),
                toWarehouseId: @js((string) old('to_warehouse_id', '')),
                locations: @js($locationOptions),
                items: @js($itemOptions),
                stocks: @js($stockRows),
                rows: @js(array_values($defaultRows)),
                get fromLocations() {
                    if (! this.fromWarehouseId) {
                        return [];
                    }
                    return this.locations.filter((loc) => loc.warehouse_id === String(this.fromWarehouseId));
                },
                get toLocations() {
                    if (! this.toWarehouseId) {
                        return [];
                    }
                    return this.locations.filter((loc) => loc.warehouse_id === String(this.toWarehouseId));
                },
                syncFromLocations() {
                    const valid = new Set(this.fromLocations.map((l) => l.id));
                    this.rows = this.rows.map((r) => ({ ...r, from_location_id: valid.has(String(r.from_location_id)) ? r.from_location_id : '' }));
                },
                syncToLocations() {
                    const valid = new Set(this.toLocations.map((l) => l.id));
                    this.rows = this.rows.map((r) => ({ ...r, to_location_id: valid.has(String(r.to_location_id)) ? r.to_location_id : '' }));
                },
                unitFor(itemId) {
                    const found = this.items.find((i) => i.id === String(itemId));
                    return found ? found.unit : '';
                },
                sourceStock(itemId, fromLocationId) {
                    if (! itemId || ! fromLocationId) {
                        return null;
                    }
                    const found = this.stocks.find((s) => s.item_id === String(itemId) && s.location_id === String(fromLocationId));
                    return found ? Number(found.quantity) : 0;
                },
                formatQty(val) {
                    if (val === null || val === undefined) {
                        return '-';
                    }
                    return Number(val).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },
                addRow() {
                    this.rows.push({
                        item_id: '',
                        from_location_id: '',
                        to_location_id: '',
                        quantity: '1',
                        notes: '',
                    });
                },
                removeRow(index) {
                    if (this.rows.length > 1) {
                        this.rows.splice(index, 1);
                    }
                }
            }"
        >
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <x-input-label for="date" value="Tanggal Transfer" />
                    <x-text-input
                        id="date"
                        name="date"
                        type="date"
                        class="mt-1.5 block w-full font-mono"
                        :value="old('date', now()->toDateString())"
                        required
                    />
                    <x-input-error :messages="$errors->get('date')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="from_warehouse_id" value="Gudang Asal" />
                    <select
                        id="from_warehouse_id"
                        name="from_warehouse_id"
                        required
                        x-model="fromWarehouseId"
                        @change="syncFromLocations()"
                        class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    >
                        <option value="">Pilih gudang asal...</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) old('from_warehouse_id', '') === (string) $warehouse->id)>
                                {{ $warehouse->code }} - {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('from_warehouse_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="to_warehouse_id" value="Gudang Tujuan" />
                    <select
                        id="to_warehouse_id"
                        name="to_warehouse_id"
                        required
                        x-model="toWarehouseId"
                        @change="syncToLocations()"
                        class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    >
                        <option value="">Pilih gudang tujuan...</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) old('to_warehouse_id', '') === (string) $warehouse->id)>
                                {{ $warehouse->code }} - {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('to_warehouse_id')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="notes" value="Catatan Transfer (Opsional)" />
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    maxlength="1000"
                    placeholder="Alasan pemindahan stok atau keterangan pengiriman internal"
                    class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >{{ old('notes', '') }}</textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
            </div>

            <div class="border-t border-slate-200 pt-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Rincian Barang Dipindahkan</h2>
                        <p class="text-xs text-slate-600">Pilih barang, lokasi asal, lokasi tujuan (tidak boleh identik), dan jumlah yang dipindahkan.</p>
                    </div>
                    <button
                        type="button"
                        @click="addRow()"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-800 hover:bg-slate-50"
                    >
                        Tambah Baris Barang
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-for="(row, index) in rows" :key="index">
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="font-mono text-xs font-semibold text-slate-700" x-text="'Baris #' + (index + 1)"></span>
                                    <template x-if="row.item_id && row.from_location_id">
                                        <span
                                            class="inline-flex items-center rounded border px-2 py-0.5 font-mono text-xs tabular-nums"
                                            :class="sourceStock(row.item_id, row.from_location_id) > 0 ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-red-200 bg-red-50 text-red-900'"
                                        >
                                            Stok rak asal: <span class="ms-1 font-semibold" x-text="formatQty(sourceStock(row.item_id, row.from_location_id))"></span>
                                            <span class="ms-1" x-text="unitFor(row.item_id)"></span>
                                        </span>
                                    </template>
                                </div>

                                <button
                                    type="button"
                                    x-show="rows.length > 1"
                                    @click="removeRow(index)"
                                    class="inline-flex items-center justify-center min-h-[36px] px-2.5 py-1 rounded border border-red-200 bg-white text-xs font-medium text-red-700 hover:bg-red-50"
                                >
                                    Hapus Baris
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                <div class="md:col-span-3">
                                    <label :for="'item_' + index" class="block text-xs font-medium text-slate-700">Barang (SKU)</label>
                                    <select
                                        :id="'item_' + index"
                                        :name="'items[' + index + '][item_id]'"
                                        x-model="row.item_id"
                                        required
                                        class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                    >
                                        <option value="">Pilih barang...</option>
                                        <template x-for="item in items" :key="item.id">
                                            <option :value="item.id" x-text="item.label"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="md:col-span-3">
                                    <label :for="'from_loc_' + index" class="block text-xs font-medium text-slate-700">Lokasi Asal</label>
                                    <select
                                        :id="'from_loc_' + index"
                                        :name="'items[' + index + '][from_location_id]'"
                                        x-model="row.from_location_id"
                                        :disabled="! fromWarehouseId"
                                        required
                                        class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
                                    >
                                        <option value="">Pilih lokasi asal...</option>
                                        <template x-for="loc in fromLocations" :key="loc.id">
                                            <option :value="loc.id" x-text="loc.label"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="md:col-span-3">
                                    <label :for="'to_loc_' + index" class="block text-xs font-medium text-slate-700">Lokasi Tujuan</label>
                                    <select
                                        :id="'to_loc_' + index"
                                        :name="'items[' + index + '][to_location_id]'"
                                        x-model="row.to_location_id"
                                        :disabled="! toWarehouseId"
                                        required
                                        class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
                                    >
                                        <option value="">Pilih lokasi tujuan...</option>
                                        <template x-for="loc in toLocations" :key="loc.id">
                                            <option :value="loc.id" x-text="loc.label"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="md:col-span-1">
                                    <label :for="'qty_' + index" class="block text-xs font-medium text-slate-700">Jumlah</label>
                                    <input
                                        :id="'qty_' + index"
                                        :name="'items[' + index + '][quantity]'"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        x-model="row.quantity"
                                        required
                                        class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white font-mono text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <label :for="'line_notes_' + index" class="block text-xs font-medium text-slate-700">Catatan</label>
                                    <input
                                        :id="'line_notes_' + index"
                                        :name="'items[' + index + '][notes]'"
                                        type="text"
                                        maxlength="255"
                                        x-model="row.notes"
                                        placeholder="Opsional"
                                        class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                    />
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-slate-200">
                <a
                    href="{{ route('transfers.index') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50"
                >
                    Batal
                </a>

                <x-primary-button>Proses Transfer Stok</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
