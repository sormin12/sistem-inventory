@props([
    'groups' => [],
    'collapsible' => false,
])

<nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
    @foreach ($groups as $group)
        <div>
            <p
                @if($collapsible) x-show="!sidebarCollapsed" x-cloak @endif
                class="px-3 mb-2 text-xs font-semibold text-slate-500"
            >
                {{ $group['label'] }}
            </p>
            @if ($collapsible)
                <div x-show="sidebarCollapsed" x-cloak class="mx-3 mb-2 border-t border-slate-200" aria-hidden="true"></div>
            @endif

            <ul class="space-y-1">
                @foreach ($group['items'] as $item)
                    <li>
                        @if ($item['available'] && $item['route'])
                            <a
                                href="{{ route($item['route']) }}"
                                @if($collapsible) :title="sidebarCollapsed ? @js($item['label']) : ''" @endif
                                @if($item['active']) aria-current="page" @endif
                                class="group flex items-center gap-3 min-h-[44px] px-3 py-2 rounded-md border-l-2 text-sm transition-colors duration-150 {{ $item['active'] ? 'border-blue-700 bg-blue-50 text-blue-800 font-semibold' : 'border-transparent text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                @if($collapsible) :class="sidebarCollapsed ? 'justify-center px-2' : ''" @endif
                            >
                                <x-sidebar-icon
                                    :name="$item['icon']"
                                    class="w-5 h-5 shrink-0 {{ $item['active'] ? 'text-blue-700' : 'text-slate-500 group-hover:text-slate-700' }}"
                                />
                                <span @if($collapsible) x-show="!sidebarCollapsed" x-cloak @endif class="truncate">
                                    {{ $item['label'] }}
                                </span>
                                @if($collapsible)
                                    <span x-show="sidebarCollapsed" x-cloak class="sr-only">{{ $item['label'] }}</span>
                                @endif
                            </a>
                        @else
                            <div
                                aria-disabled="true"
                                @if($collapsible) :title="sidebarCollapsed ? @js($item['label'] . ' (Segera hadir)') : ''" @endif
                                class="flex items-center justify-between gap-2 min-h-[44px] px-3 py-2 rounded-md border-l-2 border-transparent text-sm text-slate-500 cursor-not-allowed select-none"
                                @if($collapsible) :class="sidebarCollapsed ? 'justify-center px-2' : ''" @endif
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-sidebar-icon :name="$item['icon']" class="w-5 h-5 shrink-0 text-slate-400" />
                                    <span @if($collapsible) x-show="!sidebarCollapsed" x-cloak @endif class="truncate">
                                        {{ $item['label'] }}
                                    </span>
                                </div>
                                <span
                                    @if($collapsible) x-show="!sidebarCollapsed" x-cloak @endif
                                    class="shrink-0 rounded bg-slate-100 border border-slate-200 px-1.5 py-0.5 text-[11px] font-medium text-slate-600"
                                >
                                    Segera
                                </span>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
