<x-app-layout title="Tambah Lokasi Penyimpanan">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('locations.index') }}" class="text-slate-600 hover:text-slate-900">Lokasi</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Tambah Lokasi</span>
        </nav>
    </x-slot>

    <div class="max-w-3xl">
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Tambah Lokasi Penyimpanan</h1>
            <p class="mt-1 text-sm text-slate-600">Tentukan gudang, kode lokasi unik, rak/zona, dan posisi bin.</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-lg p-5 sm:p-8">
            @include('locations.partials.form', [
                'action' => route('locations.store'),
                'method' => 'POST',
                'warehouses' => $warehouses,
                'defaultWarehouseId' => $defaultWarehouseId,
                'submitLabel' => 'Simpan Lokasi',
            ])
        </div>
    </div>
</x-app-layout>
