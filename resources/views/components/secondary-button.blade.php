<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 rounded-md font-medium text-sm text-slate-800 hover:bg-slate-50 active:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:opacity-50 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
