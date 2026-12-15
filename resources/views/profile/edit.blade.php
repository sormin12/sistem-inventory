<x-app-layout title="Profil Saya">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Profil Saya</span>
        </nav>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Profil & Keamanan Akun</h1>
            <p class="mt-1 text-sm text-slate-600">
                Kelola informasi profil serta kata sandi akun Anda.
            </p>
        </div>

        <div class="p-5 sm:p-8 bg-white border border-slate-200 rounded-lg">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-5 sm:p-8 bg-white border border-slate-200 rounded-lg">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-5 sm:p-8 bg-white border border-slate-200 rounded-lg">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
