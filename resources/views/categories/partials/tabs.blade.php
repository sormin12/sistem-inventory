<div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    @can('categories.view')
        <a
            href="{{ route('categories.index') }}"
            class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-md text-sm font-medium transition-colors duration-150 {{ request()->routeIs('categories.*') ? 'bg-blue-50 text-blue-800 border border-blue-200 font-semibold' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}"
        >
            Kategori Barang
        </a>
    @endcan

    @can('units.view')
        <a
            href="{{ route('units.index') }}"
            class="inline-flex items-center min-h-[44px] px-4 py-2 rounded-md text-sm font-medium transition-colors duration-150 {{ request()->routeIs('units.*') ? 'bg-blue-50 text-blue-800 border border-blue-200 font-semibold' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}"
        >
            Satuan Barang
        </a>
    @endcan
</div>
