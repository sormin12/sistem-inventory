<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Sistem Inventory - Kontrol Persediaan Gudang</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=ibm-plex-mono:400,500|ibm-plex-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 bg-slate-50 antialiased min-h-screen flex flex-col">
        <header class="bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 min-h-[44px] rounded-md">
                    <x-application-logo class="w-8 h-8 shrink-0" />
                    <span class="font-semibold text-base text-slate-900">Sistem Inventory</span>
                </a>

                @if (Route::has('login'))
                    <nav aria-label="Akses akun" class="flex items-center gap-2.5">
                        @auth
                            <a
                                href="{{ route('dashboard') }}"
                                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                            >
                                Buka Dashboard
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                            >
                                Masuk ke Workspace
                            </a>
                        @endauth
                    </nav>
                @endif
            </div>
        </header>

        <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16 space-y-12">
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-7 space-y-5">
                    <h1 class="text-3xl sm:text-4xl font-semibold text-slate-900 leading-tight tracking-tight">
                        Kontrol stok gudang, mutasi barang, dan stock opname dalam satu sistem terpusat.
                    </h1>
                    <p class="text-base text-slate-700 leading-relaxed max-w-2xl">
                        Dirancang untuk menggantikan pencatatan manual dengan kartu stok kronologis yang akurat, validasi kecukupan stok otomatis, persetujuan berjenjang, serta pelaporan siap ekspor.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        @auth
                            <a
                                href="{{ route('dashboard') }}"
                                class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                            >
                                Buka Dashboard
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
                            >
                                Masuk ke Workspace
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="lg:col-span-5 bg-white border border-slate-200 rounded-lg p-6 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900 border-b border-slate-200 pb-3">
                        Pembagian Peran Operasional (RBAC)
                    </h2>
                    <dl class="space-y-3.5 text-sm">
                        <div>
                            <dt class="font-semibold text-slate-900">Super Admin</dt>
                            <dd class="text-slate-600 mt-0.5">Mengelola pengguna, matriks hak akses, master data, transaksi, dan laporan.</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-900">Manajer</dt>
                            <dd class="text-slate-600 mt-0.5">Menyetujui permintaan barang keluar, memvalidasi hasil stock opname, dan memantau laporan.</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-900">Staf Gudang</dt>
                            <dd class="text-slate-600 mt-0.5">Mengelola data master dan memproses barang masuk, barang keluar, transfer stok, serta opname fisik.</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-900">Auditor</dt>
                            <dd class="text-slate-600 mt-0.5">Akses hanya-baca untuk meninjau dashboard KPI, seluruh laporan persediaan, dan ekspor data.</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </main>

        <footer class="bg-white border-t border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-600">
                <span>Sistem Inventory</span>
                <span class="font-mono">Zona Waktu: Asia/Jakarta</span>
            </div>
        </footer>
    </body>
</html>
