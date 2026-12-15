<x-app-layout title="Role & Hak Akses">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('users.index') }}" class="text-slate-600 hover:text-slate-900">Manajemen User</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Role & Hak Akses</span>
        </nav>
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Role & Matriks Hak Akses</h1>
            <p class="mt-1 text-sm text-slate-600">
                Kelola cakupan izin per modul untuk 4 peran bawaan sistem (<span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalPermissions) }}</span> izin tersedia).
            </p>
        </div>

        <a
            href="{{ route('users.index') }}"
            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
        >
            Kembali ke Daftar User
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach ($roles as $role)
            <article class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="text-lg font-semibold text-slate-900">{{ $role->name }}</h2>
                        <span class="shrink-0 rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-800 font-mono tabular-nums">
                            {{ $role->permissions_count }} / {{ $totalPermissions }} izin
                        </span>
                    </div>

                    <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                        {{ $role->description ?? 'Tidak ada deskripsi peran.' }}
                    </p>
                </div>

                <div class="pt-4 border-t border-slate-200 flex items-center justify-between gap-4">
                    <span class="text-xs text-slate-600">
                        <span class="font-mono font-semibold text-slate-900 tabular-nums">{{ number_format($role->users_count) }}</span> pengguna aktif dengan role ini
                    </span>

                    <a
                        href="{{ route('roles.edit', $role) }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                    >
                        Atur Hak Akses
                    </a>
                </div>
            </article>
        @endforeach
    </div>
</x-app-layout>
