@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-11 rounded-xl border-slate-200 bg-white text-night shadow-sm placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500 disabled:bg-canvas disabled:text-slate-500']) }}>
