@props(['title' => 'Masuk'])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} - Sistem Inventory</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=ibm-plex-mono:400,500|ibm-plex-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 bg-slate-50 antialiased">
        <div class="min-h-screen grid lg:grid-cols-12">
            <aside class="hidden lg:flex lg:col-span-5 bg-slate-900 text-slate-100 flex-col justify-between p-10 xl:p-12 border-r border-slate-800">
                <div>
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-3 text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400 rounded-md">
                        <x-application-logo class="w-9 h-9 shrink-0" />
                        <div>
                            <span class="block text-base font-semibold tracking-tight text-white">Sistem Inventory</span>
                            <span class="block text-xs text-slate-400">Kontrol Persediaan Terpusat</span>
                        </div>
                    </a>

                    <div class="mt-14 max-w-md">
                        <p class="text-2xl font-semibold leading-snug text-white">
                            Pencatatan stok terpusat, akurat, dan dapat diaudit di setiap gudang.
                        </p>
                        <p class="mt-4 text-sm leading-relaxed text-slate-300">
                            Dirancang untuk tim operasional gudang, manajer persediaan, dan auditor guna menjaga kejelasan saldo barang masuk, keluar, mutasi lokasi, serta stock opname.
                        </p>
                    </div>

                    <dl class="mt-12 space-y-6 max-w-md border-t border-slate-800 pt-8">
                        <div class="flex gap-4">
                            <dt class="font-mono text-xs font-medium text-blue-400 pt-0.5 tabular-nums">01</dt>
                            <dd class="text-sm text-slate-300">
                                <span class="block font-medium text-white">Kartu Stok Kronologis</span>
                                Setiap mutasi barang masuk, keluar, dan penyesuaian tercatat permanen dengan saldo berjalan.
                            </dd>
                        </div>
                        <div class="flex gap-4">
                            <dt class="font-mono text-xs font-medium text-blue-400 pt-0.5 tabular-nums">02</dt>
                            <dd class="text-sm text-slate-300">
                                <span class="block font-medium text-white">Hak Akses Berbasis Peran</span>
                                Pemisahan kewenangan antara Super Admin, Manajer, Staf Gudang, dan Auditor.
                            </dd>
                        </div>
                        <div class="flex gap-4">
                            <dt class="font-mono text-xs font-medium text-blue-400 pt-0.5 tabular-nums">03</dt>
                            <dd class="text-sm text-slate-300">
                                <span class="block font-medium text-white">Jejak Audit Permanen</span>
                                Aktivitas autentikasi, perubahan peran, dan data penting terekam otomatis di audit log.
                            </dd>
                        </div>
                    </dl>
                </div>

                <p class="text-xs text-slate-400 border-t border-slate-800 pt-6">
                    Operasional Gudang &bull; Zona Waktu Default Asia/Jakarta
                </p>
            </aside>

            <main class="lg:col-span-7 flex flex-col justify-center items-center px-4 py-10 sm:px-8">
                <div class="w-full max-w-md">
                    <div class="flex items-center gap-3 mb-8 lg:hidden">
                        <x-application-logo class="w-9 h-9 shrink-0" />
                        <div>
                            <span class="block text-base font-semibold text-slate-900">Sistem Inventory</span>
                            <span class="block text-xs text-slate-600">Kontrol Persediaan Terpusat</span>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-lg p-6 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
