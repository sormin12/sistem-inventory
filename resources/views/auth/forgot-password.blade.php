<x-guest-layout title="Lupa Kata Sandi">
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Atur Ulang Kata Sandi</h1>
        <p class="mt-1.5 text-sm text-slate-600">
            Masukkan alamat email terdaftar Anda dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi akun Anda.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" placeholder="nama@perusahaan.com" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <a href="{{ route('login') }}" class="text-sm font-medium text-blue-700 hover:text-blue-800 hover:underline">
                Kembali ke Login
            </a>

            <x-primary-button>
                Kirim Tautan Reset
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
