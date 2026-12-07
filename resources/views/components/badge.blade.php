@props(['variant' => 'neutral', 'dot' => false])

@php
    $styles = [
        'success' => ['text' => 'text-emerald-700', 'bg' => 'bg-emerald-50', 'dot' => 'bg-emerald-500'],
        'warning' => ['text' => 'text-amber-800', 'bg' => 'bg-amber-50', 'dot' => 'bg-amber-500'],
        'danger' => ['text' => 'text-red-700', 'bg' => 'bg-red-50', 'dot' => 'bg-red-500'],
        'neutral' => ['text' => 'text-slate-700', 'bg' => 'bg-slate-100', 'dot' => 'bg-slate-400'],
    ][$variant] ?? null;
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-xs font-semibold {$styles['text']} {$styles['bg']}"]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $styles['dot'] }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
