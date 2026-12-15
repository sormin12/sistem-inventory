<x-guest-layout title="Masuk">
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Masuk ke Sistem Inventory</h1>
        <p class="mt-1.5 text-sm text-slate-600">
            Gunakan email atau username akun Anda untuk mengakses workspace.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-md border border-red-200 bg-red-50 p-3.5 text-sm text-red-800">
            <p class="font-medium">Gagal masuk ke akun</p>
            <ul class="mt-1 list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" x-data="{ showPassword: false, submitting: false }" @submit="submitting = true" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email atau Username" />
            <x-text-input
                id="email"
                class="mt-1.5 block w-full"
                type="text"
                name="email"
                :value="old('email')"
                placeholder="nama@perusahaan.com atau username"
                required
                autofocus
                autocomplete="username"
            />
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <x-input-label for="password" value="Kata Sandi" />
                @if (Route::has('password.request'))
                    <a class="inline-flex items-center min-h-[32px] text-sm font-medium text-blue-700 hover:text-blue-800 underline-offset-4 hover:underline rounded" href="{{ route('password.request') }}">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <div class="relative mt-1.5">
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    class="min-h-[44px] w-full pl-3.5 pr-12 py-2 border-slate-300 bg-white text-slate-900 placeholder:text-slate-500 focus:border-blue-700 focus:ring-blue-700 rounded-md text-sm"
                />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-pressed="showPassword.toString()"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    class="absolute inset-y-0 right-0 flex items-center justify-center min-w-[44px] min-h-[44px] px-2.5 text-slate-600 hover:text-slate-900 rounded-r-md"
                >
                    <svg x-show="!showPassword" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-cloak x-show="showPassword" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 002.84 2.84M9.88 4.24A9.8 9.8 0 0112 4c6.5 0 10 8 10 8a17.2 17.2 0 01-3.32 4.38M6.61 6.61C4.3 8.15 2.75 10.67 2 12c0 0 3.5 8 10 8 1.72 0 3.29-.44 4.65-1.17"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center min-h-[44px] select-none">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="w-4 h-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
                    name="remember"
                >
                <span class="ms-2.5 text-sm text-slate-700">Ingat sesi pada perangkat ini</span>
            </label>
        </div>

        <x-primary-button class="w-full" ::disabled="submitting">
            <span x-show="!submitting">Masuk ke Workspace</span>
            <span x-cloak x-show="submitting">Memverifikasi...</span>
        </x-primary-button>
    </form>
</x-guest-layout>
