@php
    $locationOptions = $locations->map(fn ($loc) => [
        'id' => (string) $loc->id,
        'warehouse_id' => (string) $loc->warehouse_id,
        'label' => trim($loc->code . ($loc->rack_zone ? ' - ' . $loc->rack_zone : '')),
    ])->values()->all();
@endphp

<x-app-layout title="Buat Sesi Stock Opname">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('stock-opnames.index') }}" class="text-slate-600 hover:text-slate-900">Stock Opname</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Buat Sesi</span>
        </nav>
    </x-slot>

    <div>
        <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Buat Sesi Stock Opname</h1>
        <p class="mt-1 text-sm text-slate-600">Sistem mengambil snapshot saldo stok saat ini pada gudang/cakupan yang dipilih sebagai acuan hitung fisik.</p>
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                <p class="font-semibold">Periksa kembali parameter sesi opname:</p>
                <ul class="mt-2 list-disc list-inside space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('stock-opnames.store') }}"
            class="space-y-6"
            x-data="{
                warehouseId: @js((string) old('warehouse_id', '')),
                locationId: @js((string) old('location_id', '')),
                locations: @js($locationOptions),
                get filteredLocations() {
                    if (! this.warehouseId) {
                        return [];
                    }
                    return this.locations.filter((l) => l.warehouse_id === String(this.warehouseId));
                },
                syncLocation() {
                    const valid = new Set(this.filteredLocations.map((l) => l.id));
                    if (! valid.has(String(this.locationId))) {
                        this.locationId = '';
                    }
                }
            }"
        >
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <x-input-label for="opname_date" value="Tanggal Stock Opname" />
                    <x-text-input
                        id="opname_date"
                        name="opname_date"
                        type="date"
                        class="mt-1.5 block w-full font-mono"
                        :value="old('opname_date', now()->toDateString())"
                        required
                    />
                    <x-input-error :messages="$errors->get('opname_date')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="warehouse_id" value="Gudang" />
                    <select
                        id="warehouse_id"
                        name="warehouse_id"
                        required
                        x-model="warehouseId"
                        @change="syncLocation()"
                        class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    >
                        <option value="">Pilih gudang...</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id', '') === (string) $warehouse->id)>
                                {{ $warehouse->code }} - {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('warehouse_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="location_id" value="Lokasi Rak Spesifik (Opsional)" />
                    <select
                        id="location_id"
                        name="location_id"
                        x-model="locationId"
                        :disabled="! warehouseId"
                        class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 disabled:bg-slate-100 disabled:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
                    >
                        <option value="">Semua lokasi di gudang</option>
                        <template x-for="loc in filteredLocations" :key="loc.id">
                            <option :value="loc.id" x-text="loc.label"></option>
                        </template>
                    </select>
                    <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="category_id" value="Filter Kategori Barang (Opsional)" />
                    <select
                        id="category_id"
                        name="category_id"
                        class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    >
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', '') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="notes" value="Catatan Sesi (Opsional)" />
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    maxlength="1000"
                    placeholder="Contoh: Opname akhir bulan atau audit stok rak bahan baku"
                    class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >{{ old('notes', '') }}</textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-slate-200">
                <a
                    href="{{ route('stock-opnames.index') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50"
                >
                    Batal
                </a>

                <x-primary-button>Buat Sesi &amp; Ambil Snapshot</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
