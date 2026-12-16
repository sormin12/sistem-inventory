@php
    $isEdit = isset($inbound) && $inbound->exists;

    $defaultRows = old('items');
    if (! is_array($defaultRows)) {
        if ($isEdit && $inbound->items->isNotEmpty()) {
            $defaultRows = $inbound->items->map(fn ($line) => [
                'item_id' => (string) $line->item_id,
                'location_id' => (string) $line->location_id,
                'quantity' => (string) $line->quantity,
                'notes' => (string) ($line->notes ?? ''),
            ])->values()->all();
        } else {
            $defaultRows = [
                [
                    'item_id' => '',
                    'location_id' => '',
                    'quantity' => '1',
                    'notes' => '',
                ],
            ];
        }
    }

    $locationOptions = $locations->map(fn ($loc) => [
        'id' => (string) $loc->id,
        'warehouse_id' => (string) $loc->warehouse_id,
        'label' => trim($loc->code . ($loc->rack_zone ? ' - ' . $loc->rack_zone : '') . ($loc->bin_position ? ' / ' . $loc->bin_position : '')),
    ])->values()->all();

    $itemOptions = $items->map(fn ($item) => [
        'id' => (string) $item->id,
        'label' => $item->sku_code . ' - ' . $item->name,
        'unit' => $item->unit?->abbreviation ?? '',
    ])->values()->all();
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
        <p class="font-semibold">Periksa kembali input transaksi barang masuk:</p>
        <ul class="mt-2 list-disc list-inside space-y-1 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div
    class="space-y-6"
    x-data="{
        warehouseId: @js((string) old('warehouse_id', $inbound->warehouse_id ?? '')),
        locations: @js($locationOptions),
        items: @js($itemOptions),
        rows: @js(array_values($defaultRows)),
        get filteredLocations() {
            if (! this.warehouseId) {
                return [];
            }
            return this.locations.filter((loc) => loc.warehouse_id === String(this.warehouseId));
        },
        syncLocationsForWarehouse() {
            const validIds = new Set(this.filteredLocations.map((l) => l.id));
            this.rows = this.rows.map((row) => ({
                ...row,
                location_id: validIds.has(String(row.location_id)) ? row.location_id : '',
            }));
        },
        unitFor(itemId) {
            const found = this.items.find((i) => i.id === String(itemId));
            return found ? found.unit : '';
        },
        addRow() {
            this.rows.push({
                item_id: '',
                location_id: '',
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
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label for="date" value="Tanggal Transaksi" />
            <x-text-input
                id="date"
                name="date"
                type="date"
                class="mt-1.5 block w-full font-mono"
                :value="old('date', $isEdit ? $inbound->date?->toDateString() : now()->toDateString())"
                required
            />
            <x-input-error :messages="$errors->get('date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="reference_no" value="No. Surat Jalan / Referensi Supplier (Opsional)" />
            <x-text-input
                id="reference_no"
                name="reference_no"
                type="text"
                class="mt-1.5 block w-full font-mono"
                :value="old('reference_no', $inbound->reference_no ?? '')"
                placeholder="Contoh: SJ-2026-0041"
                maxlength="100"
            />
            <x-input-error :messages="$errors->get('reference_no')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="supplier_id" value="Supplier" />
            <select
                id="supplier_id"
                name="supplier_id"
                required
                class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
            >
                <option value="">Pilih supplier...</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $inbound->supplier_id ?? '') === (string) $supplier->id)>
                        {{ $supplier->code }} - {{ $supplier->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('supplier_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="warehouse_id" value="Gudang Tujuan" />
            <select
                id="warehouse_id"
                name="warehouse_id"
                required
                x-model="warehouseId"
                @change="syncLocationsForWarehouse()"
                class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
            >
                <option value="">Pilih gudang tujuan...</option>
                @foreach ($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id', $inbound->warehouse_id ?? '') === (string) $warehouse->id)>
                        {{ $warehouse->code }} - {{ $warehouse->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('warehouse_id')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="notes" value="Catatan Transaksi (Opsional)" />
        <textarea
            id="notes"
            name="notes"
            rows="2"
            maxlength="1000"
            placeholder="Catatan pengiriman, nomor kendaraan, atau kondisi fisik kemasan"
            class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
        >{{ old('notes', $inbound->notes ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>

    <div class="border-t border-slate-200 pt-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Rincian Barang Diterima</h2>
                <p class="text-xs text-slate-600">Pilih barang, lokasi rak/bin di gudang tujuan, dan jumlah yang diterima.</p>
            </div>
            <button
                type="button"
                @click="addRow()"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-800 hover:bg-slate-50"
            >
                Tambah Baris Barang
            </button>
        </div>

        <template x-if="! warehouseId">
            <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                Pilih <strong>Gudang Tujuan</strong> terlebih dahulu agar daftar lokasi rak/bin yang tersedia tampil sesuai gudang tersebut.
            </div>
        </template>

        <div class="mt-4 space-y-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="font-mono text-xs font-semibold text-slate-700" x-text="'Baris #' + (index + 1)"></span>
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
                        <div class="md:col-span-4">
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
                            <label :for="'location_' + index" class="block text-xs font-medium text-slate-700">Lokasi Rak / Bin</label>
                            <select
                                :id="'location_' + index"
                                :name="'items[' + index + '][location_id]'"
                                x-model="row.location_id"
                                :disabled="! warehouseId"
                                required
                                class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
                            >
                                <option value="">Pilih lokasi...</option>
                                <template x-for="loc in filteredLocations" :key="loc.id">
                                    <option :value="loc.id" x-text="loc.label"></option>
                                </template>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label :for="'qty_' + index" class="block text-xs font-medium text-slate-700">
                                Jumlah <span class="font-mono text-slate-500" x-text="unitFor(row.item_id) ? '(' + unitFor(row.item_id) + ')' : ''"></span>
                            </label>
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

                        <div class="md:col-span-3">
                            <label :for="'line_notes_' + index" class="block text-xs font-medium text-slate-700">Catatan Baris</label>
                            <input
                                :id="'line_notes_' + index"
                                :name="'items[' + index + '][notes]'"
                                type="text"
                                maxlength="255"
                                x-model="row.notes"
                                placeholder="Batch / keterangan (opsional)"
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
            href="{{ $isEdit ? route('inbound.show', $inbound) : route('inbound.index') }}"
            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50"
        >
            Batal
        </a>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <button
                type="submit"
                name="action"
                value="draft"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-900 hover:bg-slate-50"
            >
                Simpan sebagai Draft
            </button>

            @can('inbound.finalize')
                <button
                    type="submit"
                    name="action"
                    value="final"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white rounded-md text-sm font-medium transition-colors duration-150"
                >
                    Simpan &amp; Finalisasi Stok
                </button>
            @endcan
        </div>
    </div>
</div>
