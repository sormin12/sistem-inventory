<x-app-layout title="Ubah Pengguna">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('users.index') }}" class="text-slate-600 hover:text-slate-900">Manajemen User</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Ubah {{ $user->name }}</span>
        </nav>
    </x-slot>

    <div class="max-w-3xl">
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Ubah Data Pengguna</h1>
            <p class="mt-1 text-sm text-slate-600">
                Perbarui identitas akun, status aktif, atau peran akses untuk <span class="font-medium text-slate-900">{{ $user->name }}</span>.
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-lg p-5 sm:p-8">
            @include('users.partials.form', [
                'action' => route('users.update', $user),
                'method' => 'PUT',
                'user' => $user,
                'roles' => $roles,
                'currentRole' => $currentRole,
                'submitLabel' => 'Simpan Perubahan',
            ])
        </div>
    </div>
</x-app-layout>
