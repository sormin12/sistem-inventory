<x-app-layout title="Tambah Kategori Barang">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('categories.index') }}" class="text-slate-600 hover:text-slate-900">Kategori Barang</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Tambah Kategori</span>
        </nav>
    </x-slot>

    <div class="max-w-3xl">
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Tambah Kategori Barang</h1>
            <p class="mt-1 text-sm text-slate-600">Tambahkan kategori utama atau sub-kategori untuk pengelompokan barang.</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-lg p-5 sm:p-8">
            @include('categories.partials.form', [
                'action' => route('categories.store'),
                'method' => 'POST',
                'parentOptions' => $parentOptions,
                'submitLabel' => 'Simpan Kategori',
            ])
        </div>
    </div>
</x-app-layout>
