@props([
    'action',
    'method' => 'POST',
    'user' => null,
    'roles',
    'currentRole' => null,
    'submitLabel' => 'Simpan Pengguna',
])

@php
    $isEdit = $user !== null;
    $isSelf = $isEdit && auth()->id() === $user->id;
    $selectedRole = old('role', $currentRole ?? 'Staf Gudang');
    $isActive = (bool) old('is_active', $user?->is_active ?? true);
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900">
        <p class="font-semibold">Periksa kembali input formulir berikut:</p>
        <ul class="mt-1.5 list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $action }}"
    x-data="{ submitting: false, showPassword: false }"
    @submit="submitting = true"
    class="space-y-6"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5 block w-full"
                :value="old('name', $user?->name)"
                placeholder="Nama lengkap pengguna"
                required
                autofocus
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="username" value="Username" />
            <x-text-input
                id="username"
                name="username"
                type="text"
                class="mt-1.5 block w-full font-mono"
                :value="old('username', $user?->username)"
                placeholder="contoh: staf_gudang_1"
                required
            />
            <p class="mt-1 text-xs text-slate-600">Hanya huruf, angka, tanda hubung, atau garis bawah.</p>
            <x-input-error :messages="$errors->get('username')" class="mt-1.5" />
        </div>
    </div>

    <div>
        <x-input-label for="email" value="Alamat Email" />
        <x-text-input
            id="email"
            name="email"
            type="email"
            class="mt-1.5 block w-full"
            :value="old('email', $user?->email)"
            placeholder="nama@perusahaan.com"
            required
        />
        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label
                for="password"
                :value="$isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi'"
            />
            <div class="relative mt-1.5">
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    @if(! $isEdit) required @endif
                    autocomplete="new-password"
                    placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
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
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
            <input
                id="password_confirmation"
                name="password_confirmation"
                :type="showPassword ? 'text' : 'password'"
                @if(! $isEdit) required @endif
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                class="mt-1.5 min-h-[44px] w-full px-3.5 py-2 border-slate-300 bg-white text-slate-900 placeholder:text-slate-500 focus:border-blue-700 focus:ring-blue-700 rounded-md text-sm"
            />
        </div>
    </div>

    <fieldset>
        <legend class="block font-medium text-sm text-slate-800 mb-2">Tetapkan Role Pengguna</legend>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($roles as $role)
                <label
                    for="role_{{ $role->id }}"
                    class="flex items-start gap-3 p-3.5 rounded-lg border transition-colors duration-150 {{ $selectedRole === $role->name ? 'border-blue-700 bg-blue-50/50' : 'border-slate-200 bg-white hover:bg-slate-50' }}"
                >
                    <input
                        id="role_{{ $role->id }}"
                        type="radio"
                        name="role"
                        value="{{ $role->name }}"
                        @checked($selectedRole === $role->name)
                        class="mt-1 w-4 h-4 border-slate-300 text-blue-700 focus:ring-blue-700"
                    />
                    <div class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-900">{{ $role->name }}</span>
                        @if ($role->description)
                            <span class="block mt-0.5 text-xs text-slate-600 leading-relaxed">{{ $role->description }}</span>
                        @endif
                    </div>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('role')" class="mt-1.5" />
    </fieldset>

    <div class="pt-2 border-t border-slate-200">
        @if ($isSelf)
            <input type="hidden" name="is_active" value="1">
            <p class="text-sm text-slate-700 font-medium">Status Akun: Aktif</p>
            <p class="text-xs text-slate-600 mt-0.5">Akun yang sedang Anda gunakan tidak dapat dinonaktifkan dari halaman ini.</p>
        @else
            <input type="hidden" name="is_active" value="0">
            <label for="is_active" class="inline-flex items-center min-h-[44px] gap-2.5">
                <input
                    id="is_active"
                    name="is_active"
                    type="checkbox"
                    value="1"
                    @checked($isActive)
                    class="w-4 h-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
                />
                <span class="text-sm font-medium text-slate-800">Akun aktif dan dapat digunakan untuk login</span>
            </label>
        @endif
        <x-input-error :messages="$errors->get('is_active')" class="mt-1.5" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
        <a
            href="{{ route('users.index') }}"
            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md font-medium text-sm text-slate-800 hover:bg-slate-50 transition-colors duration-150"
        >
            Batal
        </a>

        <x-primary-button ::disabled="submitting">
            <span x-show="!submitting">{{ $submitLabel }}</span>
            <span x-cloak x-show="submitting">Menyimpan...</span>
        </x-primary-button>
    </div>
</form>
