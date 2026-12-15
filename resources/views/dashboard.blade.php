<x-app-layout title="Dashboard">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="font-semibold text-slate-900">Dashboard</span>
        </div>
    </x-slot>

    {{-- Primary Focus Header --}}
    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="max-w-2xl">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">
                Workspace {{ $roleName }}
            </h1>
            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                @if ($user->hasRole('Super Admin'))
                    Kelola akun pengguna, tetapkan peran akses (Super Admin, Manajer, Staf Gudang, Auditor), dan pantau aktivitas sistem.
                @elseif ($user->hasRole('Manajer'))
                    Pantau persetujuan transaksi barang keluar, hasil stock opname, dan aktivitas audit operasional gudang.
                @elseif ($user->hasRole('Staf Gudang'))
                    Kelola data master, pencatatan barang masuk dan keluar, mutasi stok, serta input perhitungan fisik opname.
                @elseif ($user->hasRole('Auditor'))
                    Tinjau ringkasan inventori, laporan persediaan, dan jejak audit secara hanya-baca tanpa mengubah data.
                @else
                    Akses ruang kerja sistem inventory sesuai izin yang diberikan oleh Super Admin.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @role('Super Admin')
                <a
                    href="{{ route('users.create') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Tambah Pengguna
                </a>
                <a
                    href="{{ route('users.index') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Kelola User & Role
                </a>
            @else
                <a
                    href="{{ route('profile.edit') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Pengaturan Profil
                </a>
            @endrole
        </div>
    </section>

    {{-- Live Database Metrics (Real Counts Only, Zero Fabricated Deltas) --}}
    <section aria-labelledby="ringkasan-data-heading" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <h2 id="ringkasan-data-heading" class="sr-only">Ringkasan Data Sistem</h2>

        @if ($user->hasRole('Super Admin'))
            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Pengguna Aktif</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['active_users']) }}
                    <span class="text-sm font-normal text-slate-600 font-sans">/ {{ number_format($stats['total_users']) }} terdaftar</span>
                </p>
                <p class="mt-2 text-xs text-slate-600">Diambil langsung dari tabel pengguna PostgreSQL.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Peran RBAC Tersedia</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_roles']) }}
                </p>
                <p class="mt-2 text-xs text-slate-600">Super Admin, Manajer, Staf Gudang, Auditor.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Kesiapan Master Data</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_units']) }}
                    <span class="text-sm font-normal text-slate-600 font-sans">satuan standar</span>
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['total_items']) }} barang aktif &bull; {{ number_format($stats['total_warehouses']) }} gudang aktif.</p>
            </div>
        @else
            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Master Barang Aktif</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_items']) }}
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['total_warehouses']) }} gudang &bull; {{ number_format($stats['total_units']) }} satuan aktif.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Permintaan Keluar Menunggu</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['pending_outbound_count']) }}
                </p>
                <p class="mt-2 text-xs text-slate-600">Dokumen berstatus menunggu persetujuan Manajer.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Opname Menunggu Persetujuan</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['opname_submitted_count']) }}
                </p>
                <p class="mt-2 text-xs text-slate-600">Total transaksi masuk tercatat: {{ number_format($stats['inbound_count']) }}.</p>
            </div>
        @endif
    </section>

    {{-- Role-Specific Operational Panels --}}
    @if ($user->hasRole('Super Admin'))
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Pengguna Terbaru</h2>
                        <p class="text-xs text-slate-600">Daftar akun yang terdaftar dan peran aktifnya.</p>
                    </div>
                    <a href="{{ route('users.index') }}" class="inline-flex items-center min-h-[36px] text-sm font-medium text-blue-700 hover:text-blue-800 hover:underline">
                        Lihat Semua
                    </a>
                </div>

                @if ($recentUsers->isEmpty())
                    <div class="p-6 text-sm text-slate-600">
                        Belum ada akun pengguna selain sesi saat ini. Tambahkan pengguna baru melalui menu Manajemen User.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Pengguna</th>
                                    <th scope="col" class="px-5 py-3">Role</th>
                                    <th scope="col" class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($recentUsers as $item)
                                    <tr>
                                        <td class="px-5 py-3">
                                            <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                            <p class="text-xs font-mono text-slate-600">{{ '@' . ($item->username ?? '-') }} &bull; {{ $item->email }}</p>
                                        </td>
                                        <td class="px-5 py-3 text-slate-700">
                                            {{ $item->getRoleNames()->first() ?? 'Tanpa Role' }}
                                        </td>
                                        <td class="px-5 py-3">
                                            @if ($item->is_active)
                                                <span class="inline-flex items-center rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                                            @else
                                                <span class="inline-flex items-center rounded bg-slate-100 border border-slate-200 px-2 py-0.5 text-xs font-medium text-slate-700">Nonaktif</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-base font-semibold text-slate-900">Aktivitas Audit Terbaru</h2>
                    <p class="text-xs text-slate-600">Catatan langsung dari tabel <span class="font-mono">audit_logs</span>.</p>
                </div>

                @if ($recentAuditLogs->isEmpty())
                    <div class="p-6 text-sm text-slate-600">
                        Belum ada catatan aktivitas yang direkam. Aktivitas login, perubahan user, dan perubahan hak akses akan muncul di sini.
                    </div>
                @else
                    <ul class="divide-y divide-slate-200">
                        @foreach ($recentAuditLogs as $log)
                            <li class="px-5 py-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">
                                        {{ $log->action }}
                                    </span>
                                    <span class="text-xs text-slate-600 font-mono tabular-nums">
                                        {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                    </span>
                                </div>
                                <p class="mt-1.5 text-slate-800">
                                    <span class="font-medium">{{ $log->user?->name ?? 'Sistem' }}</span>
                                    pada modul <span class="font-mono text-xs">{{ $log->module }}</span>
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @elseif ($user->can('audit_logs.view'))
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-semibold text-slate-900">Jejak Audit Terbaru</h2>
                <p class="text-xs text-slate-600">Ringkasan aktivitas autentikasi dan perubahan data sistem.</p>
            </div>

            @if ($recentAuditLogs->isEmpty())
                <div class="p-6 text-sm text-slate-600">
                    Belum ada catatan audit. Aktivitas pengguna akan tercatat secara otomatis di tabel audit log.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3">Waktu</th>
                                <th scope="col" class="px-5 py-3">Pengguna</th>
                                <th scope="col" class="px-5 py-3">Aksi</th>
                                <th scope="col" class="px-5 py-3">Modul</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($recentAuditLogs as $log)
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-700 tabular-nums">
                                        {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="font-mono text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $log->module }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @else
        <section class="bg-white border border-slate-200 rounded-lg p-6">
            <h2 class="text-base font-semibold text-slate-900">Status Operasional Gudang</h2>
            <p class="mt-1.5 text-sm text-slate-600">
                Belum ada transaksi barang masuk, barang keluar, atau sesi stock opname yang tercatat di database. Modul pencatatan inventori pada tahap berikutnya akan langsung terhubung ke ringkasan ini.
            </p>
        </section>
    @endif
</x-app-layout>
