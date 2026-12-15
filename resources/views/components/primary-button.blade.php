<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-blue-700 border border-transparent rounded-md font-medium text-sm text-white hover:bg-blue-800 focus:bg-blue-800 active:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:opacity-60 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
