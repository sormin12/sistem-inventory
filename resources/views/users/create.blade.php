<x-app-layout title="Tambah Pengguna">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('users.index') }}" class="text-slate-600 hover:text-slate-900">Manajemen User</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Tambah Pengguna</span>
        </nav>
    </x-slot>

    <div class="max-w-3xl">
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Tambah Pengguna Baru</h1>
            <p class="mt-1 text-sm text-slate-600">
                Buat akun baru dan tetapkan salah satu peran bawaan sistem inventory.
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-lg p-5 sm:p-8">
            @include('users.partials.form', [
                'action' => route('users.store'),
                'method' => 'POST',
                'roles' => $roles,
                'submitLabel' => 'Simpan Pengguna',
            ])
        </div>
    </div>
</x-app-layout>
