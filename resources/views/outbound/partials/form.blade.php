@php
    $defaultRows = old('items');
    if (! is_array($defaultRows)) {
        $defaultRows = [
            [
                'item_id' => '',
                'location_id' => '',
                'requested_qty' => '1',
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
        'warehouse_id' => (string) $s->warehouse_id,
        'location_id' => (string) $s->location_id,
        'quantity' => (float) $s->quantity,
    ])->values()->all();
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
        <p class="font-semibold">Periksa kembali permintaan barang keluar:</p>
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
        warehouseId: @js((string) old('warehouse_id', '')),
        locations: @js($locationOptions),
        items: @js($itemOptions),
        stocks: @js($stockRows),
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
        availableStock(itemId, locationId) {
            if (! this.warehouseId || ! itemId) {
                return null;
            }
            const total = this.stocks
                .filter((s) => {
                    if (s.warehouse_id !== String(this.warehouseId) || s.item_id !== String(itemId)) {
                        return false;
                    }
                    if (locationId) {
                        return s.location_id === String(locationId);
                    }
                    return true;
                })
                .reduce((acc, s) => acc + Number(s.quantity || 0), 0);
            return total;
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
                location_id: '',
                requested_qty: '1',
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
            <x-input-label for="date" value="Tanggal Permintaan" />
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
            <x-input-label for="warehouse_id" value="Gudang Sumber" />
            <select
                id="warehouse_id"
                name="warehouse_id"
                required
                x-model="warehouseId"
                @change="syncLocationsForWarehouse()"
                class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
            >
                <option value="">Pilih gudang sumber...</option>
                @foreach ($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id', '') === (string) $warehouse->id)>
                        {{ $warehouse->code }} - {{ $warehouse->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('warehouse_id')" class="mt-2" />
        </div>

        <div class="md:col-span-2">
            <x-input-label for="destination" value="Tujuan Pengeluaran / Pelanggan / Divisi" />
            <x-text-input
                id="destination"
                name="destination"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('destination', '')"
                placeholder="Contoh: Divisi Produksi Lini A atau PT Maju Jaya"
                maxlength="200"
                required
            />
            <x-input-error :messages="$errors->get('destination')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="notes" value="Catatan Permintaan (Opsional)" />
        <textarea
            id="notes"
            name="notes"
            rows="2"
            maxlength="1000"
            placeholder="Nomor proyek, urgensi pengiriman, atau instruksi khusus"
            class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
        >{{ old('notes', '') }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>

    <div class="border-t border-slate-200 pt-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Barang Diminta</h2>
                <p class="text-xs text-slate-600">Pilih barang dan jumlah permintaan. Lokasi rak bersifat opsional saat pengajuan dan dapat ditentukan saat proses picking.</p>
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
                Pilih <strong>Gudang Sumber</strong> terlebih dahulu untuk melihat stok tersedia per barang dan lokasi rak.
            </div>
        </template>

        <div class="mt-4 space-y-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-3">
                            <span class="font-mono text-xs font-semibold text-slate-700" x-text="'Baris #' + (index + 1)"></span>
                            <template x-if="warehouseId && row.item_id">
                                <span
                                    class="inline-flex items-center rounded border px-2 py-0.5 font-mono text-xs tabular-nums"
                                    :class="availableStock(row.item_id, row.location_id) > 0 ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-red-200 bg-red-50 text-red-900'"
                                >
                                    Stok tersedia: <span class="ms-1 font-semibold" x-text="formatQty(availableStock(row.item_id, row.location_id))"></span>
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
                            <label :for="'location_' + index" class="block text-xs font-medium text-slate-700">Lokasi Rak (Opsional)</label>
                            <select
                                :id="'location_' + index"
                                :name="'items[' + index + '][location_id]'"
                                x-model="row.location_id"
                                :disabled="! warehouseId"
                                class="mt-1 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
                            >
                                <option value="">Otomatis saat picking</option>
                                <template x-for="loc in filteredLocations" :key="loc.id">
                                    <option :value="loc.id" x-text="loc.label"></option>
                                </template>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label :for="'qty_' + index" class="block text-xs font-medium text-slate-700">
                                Jumlah Diminta <span class="font-mono text-slate-500" x-text="unitFor(row.item_id) ? '(' + unitFor(row.item_id) + ')' : ''"></span>
                            </label>
                            <input
                                :id="'qty_' + index"
                                :name="'items[' + index + '][requested_qty]'"
                                type="number"
                                step="0.01"
                                min="0.01"
                                x-model="row.requested_qty"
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
                                placeholder="Keterangan tambahan"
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
            href="{{ route('outbound.index') }}"
            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50"
        >
            Batal
        </a>

        <x-primary-button>Ajukan Permintaan Barang Keluar</x-primary-button>
    </div>
</div>
