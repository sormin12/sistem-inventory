<x-app-layout title="Catat Barang Masuk">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('inbound.index') }}" class="text-slate-600 hover:text-slate-900">Barang Masuk</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Catat Baru</span>
        </nav>
    </x-slot>

    <div>
        <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Catat Barang Masuk</h1>
        <p class="mt-1 text-sm text-slate-600">Simpan sebagai draft untuk pemeriksaan lanjutan, atau langsung finalisasi agar stok gudang bertambah otomatis.</p>
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        <form method="POST" action="{{ route('inbound.store') }}" class="space-y-6">
            @csrf
            @include('inbound.partials.form')
        </form>
    </section>
</x-app-layout>
