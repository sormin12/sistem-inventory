@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[44px] px-3.5 py-2 border-slate-300 bg-white text-slate-900 placeholder:text-slate-500 focus:border-blue-700 focus:ring-blue-700 rounded-md text-sm transition-colors duration-150']) }}>
