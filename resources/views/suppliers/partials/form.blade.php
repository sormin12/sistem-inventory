@props([
    'action',
    'method' => 'POST',
    'supplier' => null,
    'submitLabel' => 'Simpan Supplier',
])

@php
    $isActive = (bool) old('is_active', $supplier?->is_active ?? true);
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
            <x-input-label for="code" value="Kode Supplier" />
            <x-text-input
                id="code"
                name="code"
                type="text"
                class="mt-1.5 block w-full font-mono uppercase"
                :value="old('code', $supplier?->code)"
                placeholder="contoh: SUP-001"
                required
                autofocus
            />
            <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="name" value="Nama Supplier" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('name', $supplier?->name)"
                placeholder="Nama perusahaan atau pemasok"
                required
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div>
            <x-input-label for="contact_person" value="Nama Kontak (PIC)" />
            <x-text-input
                id="contact_person"
                name="contact_person"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('contact_person', $supplier?->contact_person)"
                placeholder="Nama penanggung jawab"
            />
            <x-input-error :messages="$errors->get('contact_person')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="phone" value="Telepon" />
            <x-text-input
                id="phone"
                name="phone"
                type="text"
                class="mt-1.5 block w-full font-mono"
                :value="old('phone', $supplier?->phone)"
                placeholder="contoh: 021-5550100"
            />
            <x-input-error :messages="$errors->get('phone')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5 block w-full"
                :value="old('email', $supplier?->email)"
                placeholder="kontak@pemasok.com"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>
    </div>

    <div>
        <x-input-label for="address" value="Alamat" />
        <textarea
            id="address"
            name="address"
            rows="2"
            placeholder="Alamat lengkap supplier"
            class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
        >{{ old('address', $supplier?->address) }}</textarea>
        <x-input-error :messages="$errors->get('address')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="notes" value="Catatan (Opsional)" />
        <textarea
            id="notes"
            name="notes"
            rows="2"
            placeholder="Catatan syarat pengiriman atau lead time"
            class="mt-1.5 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-blue-700 focus:ring-blue-700"
        >{{ old('notes', $supplier?->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-1.5" />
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
            <span class="text-sm font-medium text-slate-800">Supplier aktif dan tersedia pada transaksi barang masuk</span>
        </label>
        <x-input-error :messages="$errors->get('is_active')" class="mt-1.5" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
        <a
            href="{{ route('suppliers.index') }}"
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
