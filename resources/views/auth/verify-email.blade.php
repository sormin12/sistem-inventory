<x-guest-layout title="Verifikasi Email">
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Verifikasi Alamat Email</h1>
        <p class="mt-1.5 text-sm text-slate-600">
            Sebelum memulai, silakan verifikasi alamat email Anda dengan mengklik tautan yang telah dikirim ke kotak masuk email Anda.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div role="status" class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 p-3.5 text-sm font-medium text-emerald-900">
            Tautan verifikasi baru telah dikirim ke alamat email akun Anda.
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button>
                Kirim Ulang Email Verifikasi
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
