@props([
    'action',
    'method' => 'POST',
    'category' => null,
    'parentOptions',
    'submitLabel' => 'Simpan Kategori',
])

@php
    $isActive = (bool) old('is_active', $category?->is_active ?? true);
    $selectedParent = old('parent_id', $category?->parent_id);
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
            <x-input-label for="code" value="Kode Kategori" />
            <x-text-input
                id="code"
                name="code"
                type="text"
                class="mt-1.5 block w-full font-mono uppercase"
                :value="old('code', $category?->code)"
                placeholder="contoh: CAT-ELEK"
                required
                autofocus
            />
            <p class="mt-1 text-xs text-slate-600">Kode unik huruf/angka tanpa spasi.</p>
            <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="name" value="Nama Kategori" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('name', $category?->name)"
                placeholder="contoh: Perangkat Elektronik"
                required
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>
    </div>

    <div>
        <x-input-label for="parent_id" value="Kategori Induk (Opsional)" />
        <select
            id="parent_id"
            name="parent_id"
            class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
        >
            <option value="">Tidak ada (Kategori Utama)</option>
            @foreach ($parentOptions as $parent)
                <option value="{{ $parent->id }}" @selected((string) $selectedParent === (string) $parent->id)>
                    {{ $parent->code }} - {{ $parent->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-slate-600">Pilih kategori induk jika ingin membuat sub-kategori bertingkat.</p>
        <x-input-error :messages="$errors->get('parent_id')" class="mt-1.5" />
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
            <span class="text-sm font-medium text-slate-800">Kategori aktif dan dapat dipilih pada data barang</span>
        </label>
        <x-input-error :messages="$errors->get('is_active')" class="mt-1.5" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
        <a
            href="{{ route('categories.index') }}"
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
