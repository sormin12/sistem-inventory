@props(['title' => 'Dashboard'])
@php
    $authUser = auth()->user();
    $menuGroups = \App\Support\NavigationMenu::forUser($authUser);
    $primaryRole = $authUser?->getRoleNames()->first() ?? 'Pengguna';
    $initials = collect(explode(' ', trim((string) ($authUser?->name ?? 'U'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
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
    <body
        class="font-sans text-slate-900 bg-slate-50 antialiased"
        x-data="{
            sidebarCollapsed: localStorage.getItem('inv_sidebar_collapsed') === 'true',
            mobileSidebarOpen: false,
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('inv_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
            },
            closeMobileSidebar() {
                this.mobileSidebarOpen = false;
                this.$nextTick(() => this.$refs.mobileMenuTrigger?.focus());
            }
        }"
        @keydown.escape.window="if (mobileSidebarOpen) closeMobileSidebar()"
    >
        <div class="min-h-screen flex bg-slate-50">
            {{-- Desktop Sidebar --}}
            <aside
                class="hidden lg:flex lg:flex-col shrink-0 bg-white border-r border-slate-200 sticky top-0 h-screen transition-all duration-150"
                :class="sidebarCollapsed ? 'w-20' : 'w-64'"
            >
                <div class="h-16 px-3 flex items-center justify-between border-b border-slate-200 gap-2">
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex items-center gap-2.5 min-w-0 min-h-[44px] px-1 rounded-md"
                        :class="sidebarCollapsed ? 'justify-center' : ''"
                    >
                        <x-application-logo class="w-8 h-8 shrink-0" />
                        <span x-show="!sidebarCollapsed" x-cloak class="font-semibold text-sm text-slate-900 truncate">
                            Sistem Inventory
                        </span>
                    </a>

                    <button
                        type="button"
                        @click="toggleSidebar()"
                        :aria-expanded="(!sidebarCollapsed).toString()"
                        :aria-label="sidebarCollapsed ? 'Luaskan sidebar' : 'Ciutkan sidebar'"
                        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors duration-150"
                    >
                        <svg x-show="!sidebarCollapsed" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                        <svg x-cloak x-show="sidebarCollapsed" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>

                @include('layouts.partials.sidebar-items', ['groups' => $menuGroups, 'collapsible' => true])

                <div class="border-t border-slate-200 p-3">
                    <div
                        class="flex items-center gap-3 px-2 py-2 rounded-md bg-slate-50 border border-slate-200"
                        :class="sidebarCollapsed ? 'justify-center px-1' : ''"
                    >
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-slate-900 text-white text-xs font-semibold shrink-0">
                            {{ $initials }}
                        </span>
                        <div x-show="!sidebarCollapsed" x-cloak class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $authUser?->name }}</p>
                            <p class="text-[11px] font-medium text-blue-700 truncate">{{ $primaryRole }}</p>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Mobile Sidebar Drawer --}}
            <div
                x-cloak
                x-show="mobileSidebarOpen"
                class="fixed inset-0 z-50 lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Menu navigasi"
            >
                <div
                    class="fixed inset-0 bg-slate-900/50"
                    @click="closeMobileSidebar()"
                    aria-hidden="true"
                ></div>

                <aside class="relative flex flex-col w-72 max-w-[85vw] h-full bg-white border-r border-slate-200 shadow-xl">
                    <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-h-[44px]">
                            <x-application-logo class="w-8 h-8 shrink-0" />
                            <span class="font-semibold text-sm text-slate-900">Sistem Inventory</span>
                        </a>

                        <button
                            type="button"
                            @click="closeMobileSidebar()"
                            aria-label="Tutup menu navigasi"
                            class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                        >
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    @include('layouts.partials.sidebar-items', ['groups' => $menuGroups, 'collapsible' => false])
                </aside>
            </div>

            {{-- Main Column --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            x-ref="mobileMenuTrigger"
                            @click="mobileSidebarOpen = true"
                            :aria-expanded="mobileSidebarOpen.toString()"
                            aria-label="Buka menu navigasi"
                            class="lg:hidden inline-flex items-center justify-center min-w-[44px] min-h-[44px] -ms-2 rounded-md text-slate-700 hover:bg-slate-100 hover:text-slate-900"
                        >
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        <div class="min-w-0">
                            @isset($header)
                                {{ $header }}
                            @else
                                <span class="text-sm font-semibold text-slate-900 truncate">{{ $title }}</span>
                            @endisset
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span class="hidden sm:inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-800">
                            {{ $primaryRole }}
                        </span>

                        <div
                            class="relative"
                            x-data="{ open: false }"
                            @keydown.escape.stop="open = false"
                            @click.outside="open = false"
                        >
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                aria-haspopup="menu"
                                class="inline-flex items-center gap-2.5 min-h-[44px] px-2.5 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-left transition-colors duration-150"
                            >
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-slate-900 text-white text-xs font-semibold shrink-0">
                                    {{ $initials }}
                                </span>
                                <span class="hidden md:block leading-tight">
                                    <span class="block text-sm font-medium text-slate-900">{{ $authUser?->name }}</span>
                                    <span class="block text-xs font-mono text-slate-600">{{ '@' . ($authUser?->username ?? 'user') }}</span>
                                </span>
                                <svg class="w-4 h-4 text-slate-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                                </svg>
                            </button>

                            <div
                                x-cloak
                                x-show="open"
                                role="menu"
                                class="absolute right-0 mt-2 w-56 rounded-lg bg-white border border-slate-200 shadow-lg py-1.5 z-30"
                            >
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <p class="text-sm font-medium text-slate-900 truncate">{{ $authUser?->name }}</p>
                                    <p class="text-xs text-slate-600 truncate">{{ $authUser?->email }}</p>
                                    <p class="mt-1 sm:hidden text-xs font-medium text-blue-700">{{ $primaryRole }}</p>
                                </div>

                                <a
                                    href="{{ route('profile.edit') }}"
                                    role="menuitem"
                                    class="flex items-center min-h-[44px] px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900"
                                >
                                    Profil Saya
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        role="menuitem"
                                        class="w-full text-left flex items-center min-h-[44px] px-4 py-2 text-sm text-red-700 hover:bg-red-50"
                                    >
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1 w-full max-w-7xl mx-auto px-4 py-6 sm:px-6 lg:px-8 space-y-6">
                    @if (session('success'))
                        <div
                            role="status"
                            x-data="{ show: true }"
                            x-show="show"
                            class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
                        >
                            <p class="font-medium py-1">{{ session('success') }}</p>
                            <button
                                type="button"
                                @click="show = false"
                                aria-label="Tutup notifikasi"
                                class="inline-flex items-center justify-center min-w-[36px] min-h-[36px] rounded-md text-emerald-800 hover:bg-emerald-100"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div
                            role="alert"
                            x-data="{ show: true }"
                            x-show="show"
                            class="flex items-start justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900"
                        >
                            <p class="font-medium py-1">{{ session('error') }}</p>
                            <button
                                type="button"
                                @click="show = false"
                                aria-label="Tutup peringatan"
                                class="inline-flex items-center justify-center min-w-[36px] min-h-[36px] rounded-md text-red-800 hover:bg-red-100"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
