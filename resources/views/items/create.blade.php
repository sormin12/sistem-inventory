<x-app-layout title="Tambah Data Barang">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('items.index') }}" class="text-slate-600 hover:text-slate-900">Master Barang</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Tambah Barang</span>
        </nav>
    </x-slot>

    <div class="max-w-3xl">
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Tambah Data Barang</h1>
            <p class="mt-1 text-sm text-slate-600">Isi identitas SKU, kategori, satuan, harga beli/jual, dan batas stok minimum barang.</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-lg p-5 sm:p-8">
            @include('items.partials.form', [
                'action' => route('items.store'),
                'method' => 'POST',
                'categories' => $categories,
                'units' => $units,
                'submitLabel' => 'Simpan Barang',
            ])
        </div>
    </div>
</x-app-layout>
