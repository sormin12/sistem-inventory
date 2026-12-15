<x-app-layout title="Manajemen Pengguna">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Manajemen User & Role</span>
        </nav>
    </x-slot>

    {{-- Header & Primary Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Manajemen User & Role</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalUsers) }}</span> akun terdaftar
                (<span class="font-mono font-medium text-emerald-800 tabular-nums">{{ number_format($activeUsers) }}</span> aktif).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a
                href="{{ route('roles.index') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
            >
                Atur Role & Hak Akses
            </a>
            <a
                href="{{ route('users.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Tambah Pengguna
            </a>
        </div>
    </div>

    {{-- Search & Filter Bar --}}
    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <x-input-label for="search" value="Cari Pengguna" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="Nama, username, atau email"
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="role" value="Filter Role" />
                <select
                    id="role"
                    name="role"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected($roleFilter === $role->name)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <x-input-label for="status" value="Status" />
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua</option>
                    <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Terapkan</x-primary-button>
                @if ($search !== '' || $roleFilter !== '' || $statusFilter !== '')
                    <a
                        href="{{ route('users.index') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- User List --}}
    <section
        class="bg-white border border-slate-200 rounded-lg overflow-hidden"
        x-data="{ deleteTarget: null, deleteName: '' }"
    >
        @if ($users->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $roleFilter !== '' || $statusFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada pengguna yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Tidak ditemukan akun yang sesuai dengan kata kunci atau filter yang dipilih.
                    </p>
                    <div class="mt-5">
                        <a
                            href="{{ route('users.index') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50"
                        >
                            Tampilkan Semua Pengguna
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada data pengguna</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Tambahkan pengguna baru dan tetapkan role akses untuk tim gudang Anda.
                    </p>
                    <div class="mt-5">
                        <a
                            href="{{ route('users.create') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md"
                        >
                            Tambah Pengguna
                        </a>
                    </div>
                @endif
            </div>
        @else
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Pengguna</th>
                            <th scope="col" class="px-5 py-3.5">Role</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5">Login Terakhir</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($users as $item)
                            @php
                                $itemRole = $item->getRoleNames()->first() ?? 'Tanpa Role';
                                $isSelf = auth()->id() === $item->id;
                                $roleStyle = match ($itemRole) {
                                    'Super Admin' => 'bg-blue-50 border-blue-200 text-blue-800',
                                    'Manajer' => 'bg-slate-100 border-slate-300 text-slate-800',
                                    'Staf Gudang' => 'bg-amber-50 border-amber-200 text-amber-800',
                                    'Auditor' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                                    default => 'bg-slate-100 border-slate-200 text-slate-700',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-md bg-slate-900 text-white text-xs font-semibold shrink-0">
                                            {{ mb_strtoupper(mb_substr($item->name, 0, 2)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-medium text-slate-900">
                                                {{ $item->name }}
                                                @if ($isSelf)
                                                    <span class="ms-1.5 rounded bg-slate-100 border border-slate-200 px-1.5 py-0.5 text-[11px] font-medium text-slate-700">Akun Anda</span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-slate-600 font-mono">
                                                {{ '@' . ($item->username ?? '-') }} &bull; <span class="font-sans">{{ $item->email }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $roleStyle }}">
                                        {{ $itemRole }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($item->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-700" aria-hidden="true"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-500" aria-hidden="true"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600 font-mono tabular-nums">
                                    {{ $item->last_login_at ? $item->last_login_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 'Belum pernah login' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('users.edit', $item) }}"
                                            class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50"
                                        >
                                            Ubah
                                        </a>

                                        @if (! $isSelf)
                                            <form method="POST" action="{{ route('users.toggle-status', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50"
                                                >
                                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            <button
                                                type="button"
                                                @click="deleteTarget = @js(route('users.destroy', $item)); deleteName = @js($item->name); $dispatch('open-modal', 'confirm-user-deletion')"
                                                class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-800 hover:bg-red-100"
                                            >
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card List --}}
            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($users as $item)
                    @php
                        $itemRole = $item->getRoleNames()->first() ?? 'Tanpa Role';
                        $isSelf = auth()->id() === $item->id;
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                <p class="text-xs font-mono text-slate-600 truncate">{{ '@' . ($item->username ?? '-') }}</p>
                                <p class="text-xs text-slate-600 truncate">{{ $item->email }}</p>
                            </div>
                            @if ($item->is_active)
                                <span class="shrink-0 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                            @else
                                <span class="shrink-0 rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Nonaktif</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                            <span class="rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 font-medium text-blue-800">{{ $itemRole }}</span>
                            <span class="font-mono tabular-nums">
                                Login: {{ $item->last_login_at ? $item->last_login_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 'Belum pernah' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a
                                href="{{ route('users.edit', $item) }}"
                                class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50"
                            >
                                Ubah
                            </a>
                            @if (! $isSelf)
                                <form method="POST" action="{{ route('users.toggle-status', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50"
                                    >
                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <button
                                    type="button"
                                    @click="deleteTarget = @js(route('users.destroy', $item)); deleteName = @js($item->name); $dispatch('open-modal', 'confirm-user-deletion')"
                                    class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-800 hover:bg-red-100"
                                >
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($users->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $users->links() }}
                </div>
            @endif
        @endif

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-user-deletion" focusable maxWidth="md">
            <form method="POST" :action="deleteTarget" class="p-6">
                @csrf
                @method('DELETE')

                <h2 class="text-lg font-semibold text-slate-900">Hapus Pengguna</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus akun <span class="font-semibold text-slate-900" x-text="deleteName"></span>? Data akun akan dinonaktifkan secara soft delete untuk menjaga integritas riwayat transaksi.
                </p>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        Batal
                    </x-secondary-button>
                    <x-danger-button>
                        Ya, Hapus Pengguna
                    </x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
</x-app-layout>
