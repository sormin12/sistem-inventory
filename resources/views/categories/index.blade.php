<x-app-layout title="Kategori Barang">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Kategori Barang</span>
        </nav>
    </x-slot>

    @include('categories.partials.tabs')

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Kategori Barang</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalCategories) }}</span> kategori
                (<span class="font-mono font-medium text-emerald-800 tabular-nums">{{ number_format($activeCategories) }}</span> aktif).
            </p>
        </div>

        @can('categories.create')
            <a
                href="{{ route('categories.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Tambah Kategori
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('categories.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <x-input-label for="search" value="Cari Kategori" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="Kode atau nama kategori"
                />
            </div>

            <div class="md:col-span-3">
                <x-input-label for="parent_id" value="Filter Induk" />
                <select
                    id="parent_id"
                    name="parent_id"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua Level</option>
                    <option value="root" @selected($parentFilter === 'root')>Hanya Kategori Utama</option>
                    @foreach ($parentOptions as $parent)
                        <option value="{{ $parent->id }}" @selected((string) $parentFilter === (string) $parent->id)>
                            Sub dari {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <x-input-label for="status" value="Status" />
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 min-h-[44px] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">Semua</option>
                    <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <x-primary-button class="flex-1">Terapkan</x-primary-button>
                @if ($search !== '' || $parentFilter !== '' || $statusFilter !== '')
                    <a
                        href="{{ route('categories.index') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section
        class="bg-white border border-slate-200 rounded-lg overflow-hidden"
        x-data="{ deleteTarget: null, deleteName: '' }"
    >
        @if ($categories->isEmpty())
            <div class="p-8 text-center">
                @if ($search !== '' || $parentFilter !== '' || $statusFilter !== '')
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada kategori yang cocok</h2>
                    <p class="mt-1 text-sm text-slate-600">Tidak ditemukan kategori sesuai filter yang diterapkan.</p>
                    <div class="mt-5">
                        <a
                            href="{{ route('categories.index') }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md text-sm font-medium text-slate-800 hover:bg-slate-50"
                        >
                            Tampilkan Semua Kategori
                        </a>
                    </div>
                @else
                    <h2 class="text-base font-semibold text-slate-900">Belum ada kategori barang</h2>
                    <p class="mt-1 text-sm text-slate-600">Tambahkan kategori agar pengelompokan master barang lebih terstruktur.</p>
                    @can('categories.create')
                        <div class="mt-5">
                            <a
                                href="{{ route('categories.create') }}"
                                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md"
                            >
                                Tambah Kategori
                            </a>
                        </div>
                    @endcan
                @endif
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Kode</th>
                            <th scope="col" class="px-5 py-3.5">Nama Kategori</th>
                            <th scope="col" class="px-5 py-3.5">Kategori Induk</th>
                            <th scope="col" class="px-5 py-3.5">Barang / Sub</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            @if (auth()->user()->can('categories.update') || auth()->user()->can('categories.delete'))
                                <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($categories as $category)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-mono text-xs font-semibold text-slate-900">
                                    {{ $category->code }}
                                </td>
                                <td class="px-5 py-4 font-medium text-slate-900">
                                    {{ $category->name }}
                                </td>
                                <td class="px-5 py-4 text-slate-700">
                                    {{ $category->parent ? $category->parent->name : 'Kategori Utama' }}
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600 font-mono tabular-nums">
                                    {{ $category->items_count }} barang &bull; {{ $category->children_count }} sub
                                </td>
                                <td class="px-5 py-4">
                                    @if ($category->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-700" aria-hidden="true"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-500" aria-hidden="true"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                @if (auth()->user()->can('categories.update') || auth()->user()->can('categories.delete'))
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            @can('categories.update')
                                                <a
                                                    href="{{ route('categories.edit', $category) }}"
                                                    class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50"
                                                >
                                                    Ubah
                                                </a>
                                                <form method="POST" action="{{ route('categories.toggle-status', $category) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50"
                                                    >
                                                        {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endcan

                                            @can('categories.delete')
                                                <button
                                                    type="button"
                                                    @click="deleteTarget = @js(route('categories.destroy', $category)); deleteName = @js($category->name); $dispatch('open-modal', 'confirm-category-deletion')"
                                                    class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-800 hover:bg-red-100"
                                                >
                                                    Hapus
                                                </button>
                                            @endcan
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-200">
                @foreach ($categories as $category)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="font-mono text-xs font-semibold text-blue-800">{{ $category->code }}</span>
                                <p class="font-medium text-slate-900">{{ $category->name }}</p>
                                <p class="text-xs text-slate-600">
                                    Induk: {{ $category->parent ? $category->parent->name : 'Kategori Utama' }}
                                </p>
                            </div>
                            <span class="rounded-md border px-2 py-0.5 text-xs font-medium {{ $category->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <p class="text-xs font-mono text-slate-600 tabular-nums">
                            {{ $category->items_count }} barang &bull; {{ $category->children_count }} sub-kategori
                        </p>
                        @if (auth()->user()->can('categories.update') || auth()->user()->can('categories.delete'))
                            <div class="flex flex-wrap gap-2">
                                @can('categories.update')
                                    <a href="{{ route('categories.edit', $category) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800">Ubah</a>
                                @endcan
                                @can('categories.delete')
                                    <button
                                        type="button"
                                        @click="deleteTarget = @js(route('categories.destroy', $category)); deleteName = @js($category->name); $dispatch('open-modal', 'confirm-category-deletion')"
                                        class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-800"
                                    >
                                        Hapus
                                    </button>
                                @endcan
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($categories->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $categories->links() }}
                </div>
            @endif
        @endif

        <x-modal name="confirm-category-deletion" focusable maxWidth="md">
            <form method="POST" :action="deleteTarget" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-lg font-semibold text-slate-900">Hapus Kategori</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus kategori <span class="font-semibold text-slate-900" x-text="deleteName"></span>? Kategori yang masih memiliki barang atau sub-kategori tidak dapat dihapus.
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-danger-button>Ya, Hapus Kategori</x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
</x-app-layout>
