@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'mb-3 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-night']) }}>
    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    {{ $slot }}
</a>
