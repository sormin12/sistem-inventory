@props([
    'action',
    'method' => 'POST',
    'location' => null,
    'warehouses',
    'defaultWarehouseId' => null,
    'submitLabel' => 'Simpan Lokasi',
])

@php
    $isActive = (bool) old('is_active', $location?->is_active ?? true);
    $selectedWarehouse = old('warehouse_id', $location?->warehouse_id ?? $defaultWarehouseId);
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900">
        <p class="font-semibold">Periksa kembali input formulir berikut:</p>
        <ul class="mt-1.5 list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $action }}"
    x-data="{ submitting: false }"
    @submit="submitting = true"
    class="space-y-5"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label for="warehouse_id" value="Gudang" />
            <select
                id="warehouse_id"
                name="warehouse_id"
                required
                class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
            >
                <option value="">Pilih Gudang</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}" @selected((string) $selectedWarehouse === (string) $wh->id)>
                        {{ $wh->code }} - {{ $wh->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('warehouse_id')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="code" value="Kode Lokasi Unik" />
            <x-text-input
                id="code"
                name="code"
                type="text"
                class="mt-1.5 block w-full font-mono uppercase"
                :value="old('code', $location?->code)"
                placeholder="contoh: LOC-A1-01"
                required
            />
            <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div>
            <x-input-label for="rack_zone" value="Rak / Zona" />
            <x-text-input
                id="rack_zone"
                name="rack_zone"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('rack_zone', $location?->rack_zone)"
                placeholder="contoh: Zona A / Rak 1"
                required
            />
            <x-input-error :messages="$errors->get('rack_zone')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="bin_position" value="Bin / Posisi (Opsional)" />
            <x-text-input
                id="bin_position"
                name="bin_position"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('bin_position', $location?->bin_position)"
                placeholder="contoh: Level 2 - Bin B"
            />
            <x-input-error :messages="$errors->get('bin_position')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="capacity" value="Kapasitas Maksimum (Opsional)" />
            <x-text-input
                id="capacity"
                name="capacity"
                type="number"
                step="0.01"
                min="0"
                class="mt-1.5 block w-full font-mono tabular-nums"
                :value="old('capacity', $location?->capacity)"
                placeholder="contoh: 500"
            />
            <x-input-error :messages="$errors->get('capacity')" class="mt-1.5" />
        </div>
    </div>

    <div class="pt-2 border-t border-slate-200">
        <input type="hidden" name="is_active" value="0">
        <label for="is_active" class="inline-flex items-center min-h-[44px] gap-2.5">
            <input
                id="is_active"
                name="is_active"
                type="checkbox"
                value="1"
                @checked($isActive)
                class="w-4 h-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
            />
            <span class="text-sm font-medium text-slate-800">Lokasi aktif dan dapat menerima penyimpanan barang</span>
        </label>
        <x-input-error :messages="$errors->get('is_active')" class="mt-1.5" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
        <a
            href="{{ route('locations.index') }}"
            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md font-medium text-sm text-slate-800 hover:bg-slate-50"
        >
            Batal
        </a>

        <x-primary-button ::disabled="submitting">
            <span x-show="!submitting">{{ $submitLabel }}</span>
            <span x-cloak x-show="submitting">Menyimpan...</span>
        </x-primary-button>
    </div>
</form>
