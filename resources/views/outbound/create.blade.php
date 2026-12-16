<x-app-layout title="Ajukan Barang Keluar">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('outbound.index') }}" class="text-slate-600 hover:text-slate-900">Barang Keluar</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Ajukan Permintaan</span>
        </nav>
    </x-slot>

    <div>
        <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Ajukan Permintaan Barang Keluar</h1>
        <p class="mt-1 text-sm text-slate-600">Sistem memvalidasi ketersediaan stok gudang sebelum permintaan dikirim untuk persetujuan Manajer.</p>
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
        <form method="POST" action="{{ route('outbound.store') }}" class="space-y-6">
            @csrf
            @include('outbound.partials.form')
        </form>
    </section>
</x-app-layout>
