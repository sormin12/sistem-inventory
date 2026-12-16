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
                    Kelola akun pengguna, tetapkan peran akses, data master inventori, dan pantau aktivitas audit sistem.
                @elseif ($user->hasRole('Manajer'))
                    Pantau data master barang, persetujuan transaksi barang keluar, hasil stock opname, dan audit operasional gudang.
                @elseif ($user->hasRole('Staf Gudang'))
                    Kelola master data barang serta catat transaksi barang masuk, barang keluar, transfer stok, dan stock opname harian.
                @elseif ($user->hasRole('Auditor'))
                    Tinjau ringkasan inventori, laporan persediaan, dan jejak audit secara hanya-baca tanpa mengubah data.
                @else
                    Akses ruang kerja sistem inventory sesuai izin yang diberikan oleh Super Admin.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @can('inbound.create')
                <a
                    href="{{ route('inbound.create') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Catat Barang Masuk
                </a>
            @endcan
            @can('outbound.create')
                <a
                    href="{{ route('outbound.create') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Ajukan Barang Keluar
                </a>
            @endcan
            @can('items.create')
                <a
                    href="{{ route('items.create') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Tambah Barang
                </a>
            @endcan
            @can('items.view')
                <a
                    href="{{ route('items.index') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Lihat Master Barang
                </a>
            @endcan
            @role('Super Admin')
                <a
                    href="{{ route('users.index') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md transition-colors duration-150"
                >
                    Kelola User & Role
                </a>
            @endrole
        </div>
    </section>

    {{-- Live Database Metrics (Real Counts Only) --}}
    <section aria-labelledby="ringkasan-data-heading" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <h2 id="ringkasan-data-heading" class="sr-only">Ringkasan Data Sistem</h2>

        @if ($user->hasRole('Super Admin'))
            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Master Barang & Stok Minimum</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_items']) }}
                    <span class="text-sm font-normal text-slate-600 font-sans">barang aktif</span>
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['low_stock_items']) }} barang berstatus kritis/habis &bull; {{ number_format($stats['total_categories']) }} kategori.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Jaringan Gudang & Supplier</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_warehouses']) }}
                    <span class="text-sm font-normal text-slate-600 font-sans">gudang &bull; {{ number_format($stats['total_locations']) }} lokasi</span>
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['total_suppliers']) }} supplier aktif &bull; {{ number_format($stats['total_units']) }} satuan.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Pengguna & Peran RBAC</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['active_users']) }}
                    <span class="text-sm font-normal text-slate-600 font-sans">/ {{ number_format($stats['total_users']) }} user aktif</span>
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['total_roles']) }} peran terdaftar (Super Admin, Manajer, Staf Gudang, Auditor).</p>
            </div>
        @else
            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Master Barang Aktif</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_items']) }}
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['low_stock_items']) }} kritis/habis &bull; {{ number_format($stats['total_categories']) }} kategori &bull; {{ number_format($stats['total_units']) }} satuan.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Gudang, Lokasi & Supplier</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['total_warehouses']) }}
                    <span class="text-sm font-normal text-slate-600 font-sans">gudang &bull; {{ number_format($stats['total_locations']) }} rak</span>
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['total_suppliers']) }} supplier aktif terdaftar.</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-5">
                <p class="text-sm font-medium text-slate-600">Antrean Persetujuan</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 font-mono tabular-nums">
                    {{ number_format($stats['pending_outbound_count'] + $stats['opname_submitted_count']) }}
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ number_format($stats['pending_outbound_count']) }} barang keluar &bull; {{ number_format($stats['opname_submitted_count']) }} opname.</p>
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
                        Belum ada catatan aktivitas yang direkam. Aktivitas login, master data, dan perubahan hak akses akan muncul di sini.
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
            <h2 class="text-base font-semibold text-slate-900">Akses Cepat Operasional Gudang</h2>
            <p class="mt-1.5 text-sm text-slate-600">
                Catat penerimaan barang masuk, ajukan permintaan barang keluar, transfer stok antar gudang, serta lakukan stock opname dan pantau kartu stok melalui menu sidebar kiri.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('inbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">Barang Masuk</a>
                <a href="{{ route('outbound.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">Barang Keluar</a>
                <a href="{{ route('transfers.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">Transfer Stok</a>
                <a href="{{ route('stock-ledgers.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">Kartu Stok</a>
                <a href="{{ route('stock-opnames.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50">Stock Opname</a>
            </div>
        </section>
    @endif
</x-app-layout>
