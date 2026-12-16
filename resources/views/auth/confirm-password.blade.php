<x-guest-layout title="Konfirmasi Kata Sandi">
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Konfirmasi Kata Sandi</h1>
        <p class="mt-1.5 text-sm text-slate-600">
            Area ini memerlukan verifikasi ulang. Silakan masukkan kata sandi akun Anda sebelum melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end">
            <x-primary-button class="w-full">
                Konfirmasi &amp; Lanjutkan
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
