<x-app-layout title="Satuan Barang">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">Satuan Barang</span>
        </nav>
    </x-slot>

    @include('categories.partials.tabs')

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Satuan Barang</h1>
            <p class="mt-1 text-sm text-slate-600">
                Total <span class="font-mono font-medium text-slate-900 tabular-nums">{{ number_format($totalUnits) }}</span> satuan standar terdaftar.
            </p>
        </div>

        @can('units.create')
            <a
                href="{{ route('units.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-md transition-colors duration-150"
            >
                Tambah Satuan
            </a>
        @endcan
    </div>

    <section class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5">
        <form method="GET" action="{{ route('units.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-7">
                <x-input-label for="search" value="Cari Satuan" />
                <x-text-input
                    id="search"
                    name="search"
                    type="search"
                    class="mt-1.5 block w-full"
                    :value="$search"
                    placeholder="Nama satuan atau singkatan"
                />
            </div>

            <div class="md:col-span-3">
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
                @if ($search !== '' || $statusFilter !== '')
                    <a
                        href="{{ route('units.index') }}"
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
        @if ($units->isEmpty())
            <div class="p-8 text-center">
                <h2 class="text-base font-semibold text-slate-900">Tidak ada satuan ditemukan</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $search !== '' || $statusFilter !== '' ? 'Ubah filter pencarian untuk melihat daftar satuan.' : 'Tambahkan satuan barang terlebih dahulu.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Singkatan</th>
                            <th scope="col" class="px-5 py-3.5">Nama Satuan</th>
                            <th scope="col" class="px-5 py-3.5">Barang Terhubung</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            @if (auth()->user()->can('units.update') || auth()->user()->can('units.delete'))
                                <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($units as $unit)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-mono text-xs font-semibold text-slate-900">{{ $unit->abbreviation }}</td>
                                <td class="px-5 py-4 font-medium text-slate-900">{{ $unit->name }}</td>
                                <td class="px-5 py-4 text-xs font-mono text-slate-600 tabular-nums">{{ $unit->items_count }} barang</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium {{ $unit->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $unit->is_active ? 'bg-emerald-700' : 'bg-slate-500' }}" aria-hidden="true"></span>
                                        {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                @if (auth()->user()->can('units.update') || auth()->user()->can('units.delete'))
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            @can('units.update')
                                                <a href="{{ route('units.edit', $unit) }}" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">Ubah</a>
                                                <form method="POST" action="{{ route('units.toggle-status', $unit) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-md border border-slate-300 bg-white text-xs font-medium text-slate-800 hover:bg-slate-50">
                                                        {{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endcan
                                            @can('units.delete')
                                                <button
                                                    type="button"
                                                    @click="deleteTarget = @js(route('units.destroy', $unit)); deleteName = @js($unit->name); $dispatch('open-modal', 'confirm-unit-deletion')"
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

            @if ($units->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $units->links() }}
                </div>
            @endif
        @endif

        <x-modal name="confirm-unit-deletion" focusable maxWidth="md">
            <form method="POST" :action="deleteTarget" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-lg font-semibold text-slate-900">Hapus Satuan</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus satuan <span class="font-semibold text-slate-900" x-text="deleteName"></span>?
                </p>
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-danger-button>Ya, Hapus Satuan</x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
</x-app-layout>
