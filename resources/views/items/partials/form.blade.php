@props([
    'action',
    'method' => 'POST',
    'item' => null,
    'categories',
    'units',
    'submitLabel' => 'Simpan Barang',
])

@php
    $isEdit = $item !== null;
    $isActive = (bool) old('is_active', $item?->is_active ?? true);
    $selectedCategory = old('category_id', $item?->category_id);
    $selectedUnit = old('unit_id', $item?->unit_id);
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
    enctype="multipart/form-data"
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
            <x-input-label for="sku_code" value="Kode SKU" />
            <x-text-input
                id="sku_code"
                name="sku_code"
                type="text"
                class="mt-1.5 block w-full font-mono uppercase"
                :value="old('sku_code', $item?->sku_code)"
                placeholder="contoh: BRG-001"
                required
                autofocus
            />
            <p class="mt-1 text-xs text-slate-600">Kode SKU unik di seluruh sistem.</p>
            <x-input-error :messages="$errors->get('sku_code')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="name" value="Nama Barang" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('name', $item?->name)"
                placeholder="Nama lengkap barang"
                required
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label for="category_id" value="Kategori Barang" />
            <select
                id="category_id"
                name="category_id"
                required
                class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
            >
                <option value="">Pilih Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
                        {{ $category->code }} - {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category_id')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="unit_id" value="Satuan Barang" />
            <select
                id="unit_id"
                name="unit_id"
                required
                class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
            >
                <option value="">Pilih Satuan</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" @selected((string) $selectedUnit === (string) $unit->id)>
                        {{ $unit->name }} ({{ $unit->abbreviation }})
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('unit_id')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div>
            <x-input-label for="purchase_price" value="Harga Beli (Rp)" />
            <x-text-input
                id="purchase_price"
                name="purchase_price"
                type="number"
                step="0.01"
                min="0"
                class="mt-1.5 block w-full font-mono tabular-nums"
                :value="old('purchase_price', $item?->purchase_price ?? '0')"
                required
            />
            <x-input-error :messages="$errors->get('purchase_price')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="selling_price" value="Harga Jual (Rp)" />
            <x-text-input
                id="selling_price"
                name="selling_price"
                type="number"
                step="0.01"
                min="0"
                class="mt-1.5 block w-full font-mono tabular-nums"
                :value="old('selling_price', $item?->selling_price ?? '0')"
                required
            />
            <x-input-error :messages="$errors->get('selling_price')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="min_stock" value="Stok Minimum" />
            <x-text-input
                id="min_stock"
                name="min_stock"
                type="number"
                step="0.01"
                min="0"
                class="mt-1.5 block w-full font-mono tabular-nums"
                :value="old('min_stock', $item?->min_stock ?? '0')"
                required
            />
            <p class="mt-1 text-xs text-slate-600">Batas ambang status Stok Kritis.</p>
            <x-input-error :messages="$errors->get('min_stock')" class="mt-1.5" />
        </div>
    </div>

    <div>
        <x-input-label for="description" value="Deskripsi Barang (Opsional)" />
        <textarea
            id="description"
            name="description"
            rows="3"
            placeholder="Spesifikasi, ukuran, atau catatan barang"
            class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
        >{{ old('description', $item?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="image" value="Foto Barang (Opsional)" />
        @if ($isEdit && $item->image_path)
            <div class="mt-2 flex items-center gap-4">
                <img
                    src="{{ asset('storage/' . $item->image_path) }}"
                    alt="{{ $item->name }}"
                    width="64"
                    height="64"
                    class="w-16 h-16 rounded-md object-cover border border-slate-200 bg-slate-100"
                />
                <label for="remove_image" class="inline-flex items-center min-h-[44px] gap-2 text-sm text-red-700">
                    <input id="remove_image" name="remove_image" type="checkbox" value="1" class="w-4 h-4 rounded border-slate-300 text-red-700 focus:ring-red-700">
                    Hapus foto saat ini
                </label>
            </div>
        @endif
        <input
            id="image"
            name="image"
            type="file"
            accept=".jpg,.jpeg,.png,.webp"
            class="mt-1.5 block w-full text-sm text-slate-700 file:mr-4 file:min-h-[40px] file:px-4 file:py-2 file:rounded-md file:border file:border-slate-300 file:bg-white file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-50"
        />
        <p class="mt-1 text-xs text-slate-600">Format JPG, PNG, atau WEBP maksimal 2 MB.</p>
        <x-input-error :messages="$errors->get('image')" class="mt-1.5" />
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
            <span class="text-sm font-medium text-slate-800">Barang aktif dan dapat dipilih pada transaksi gudang</span>
        </label>
        <x-input-error :messages="$errors->get('is_active')" class="mt-1.5" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
        <a
            href="{{ route('items.index') }}"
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
