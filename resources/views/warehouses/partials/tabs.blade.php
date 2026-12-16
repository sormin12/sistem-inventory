<div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    @can('warehouses.view')
        <a
            href="{{ route('warehouses.index') }}"
            class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-md text-sm font-medium transition-colors duration-150 {{ request()->routeIs('warehouses.*') ? 'bg-blue-50 text-blue-800 border border-blue-200 font-semibold' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}"
        >
            Daftar Gudang
        </a>
    @endcan

    @can('locations.view')
        <a
            href="{{ route('locations.index') }}"
            class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-md text-sm font-medium transition-colors duration-150 {{ request()->routeIs('locations.*') ? 'bg-blue-50 text-blue-800 border border-blue-200 font-semibold' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}"
        >
            Lokasi / Rak / Bin
        </a>
    @endcan
</div>
