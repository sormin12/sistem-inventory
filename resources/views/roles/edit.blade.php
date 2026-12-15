<x-app-layout title="Atur Hak Akses {{ $role->name }}">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('roles.index') }}" class="text-slate-600 hover:text-slate-900">Role & Hak Akses</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">{{ $role->name }}</span>
        </nav>
    </x-slot>

    <div class="max-w-5xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Atur Hak Akses: {{ $role->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Centang izin per modul dan aksi yang boleh dijalankan oleh peran ini. Validasi hak akses diberlakukan di sisi server.
                </p>
            </div>

            <a
                href="{{ route('roles.index') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md"
            >
                Kembali
            </a>
        </div>

        @if ($role->name === 'Super Admin')
            <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                Izin inti administrasi pengguna dan peran pada <span class="font-semibold">Super Admin</span> dijaga tetap aktif secara otomatis agar akses pengelolaan sistem tidak terkunci.
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('roles.update', $role) }}"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            class="space-y-6"
        >
            @csrf
            @method('PUT')

            <div class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
                <x-input-label for="description" value="Deskripsi Peran" />
                <x-text-input
                    id="description"
                    name="description"
                    type="text"
                    class="mt-1.5 block w-full"
                    :value="old('description', $role->description)"
                    placeholder="Ringkasan tanggung jawab peran"
                />
                <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($permissionsByModule as $module => $permissions)
                    @php
                        $moduleTitle = $moduleLabels[$module] ?? ucfirst((string) $module);
                        $moduleInputSelector = 'module-group-' . $module;
                    @endphp
                    <section
                        class="bg-white border border-slate-200 rounded-lg overflow-hidden"
                        x-data="{
                            toggleAll(state) {
                                $el.querySelectorAll('input[type=checkbox]:not(:disabled)').forEach(el => el.checked = state);
                            }
                        }"
                    >
                        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                            <h2 class="text-sm font-semibold text-slate-900">{{ $moduleTitle }}</h2>
                            <div class="flex items-center gap-2 text-xs">
                                <button
                                    type="button"
                                    @click="toggleAll(true)"
                                    class="min-h-[32px] px-2 text-blue-700 hover:text-blue-800 font-medium rounded"
                                >
                                    Pilih semua
                                </button>
                                <span class="text-slate-300" aria-hidden="true">|</span>
                                <button
                                    type="button"
                                    @click="toggleAll(false)"
                                    class="min-h-[32px] px-2 text-slate-600 hover:text-slate-900 font-medium rounded"
                                >
                                    Kosongkan
                                </button>
                            </div>
                        </div>

                        <div class="p-4 space-y-1.5">
                            @foreach ($permissions as $permission)
                                @php
                                    $isChecked = in_array($permission->name, old('permissions', $assignedPermissions), true);
                                    $isLocked = $role->name === 'Super Admin' && in_array($permission->name, [
                                        'dashboard.view',
                                        'users.view',
                                        'users.create',
                                        'users.update',
                                        'users.delete',
                                        'roles.manage',
                                    ], true);
                                @endphp
                                <label
                                    for="perm_{{ $permission->id }}"
                                    class="flex items-start gap-3 min-h-[44px] px-2.5 py-2 rounded-md hover:bg-slate-50"
                                >
                                    @if ($isLocked)
                                        <input type="hidden" name="permissions[]" value="{{ $permission->name }}">
                                    @endif
                                    <input
                                        id="perm_{{ $permission->id }}"
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $permission->name }}"
                                        @checked($isChecked || $isLocked)
                                        @disabled($isLocked)
                                        class="mt-0.5 w-4 h-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
                                    />
                                    <div class="min-w-0">
                                        <span class="block text-sm font-medium text-slate-900 font-mono">{{ $permission->name }}</span>
                                        @if ($permission->description)
                                            <span class="block text-xs text-slate-600">{{ $permission->description }}</span>
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 bg-white border border-slate-200 rounded-lg p-4">
                <a
                    href="{{ route('roles.index') }}"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md font-medium text-sm text-slate-800 hover:bg-slate-50"
                >
                    Batal
                </a>

                <x-primary-button ::disabled="submitting">
                    <span x-show="!submitting">Simpan Hak Akses</span>
                    <span x-cloak x-show="submitting">Menyimpan...</span>
                </x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
