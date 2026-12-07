@props(['active' => false, 'icon' => null])

<a {{ $attributes->merge([
    'class' => 'flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400 '
        .($active ? 'bg-night-800 font-semibold text-white' : 'text-slate-300 hover:bg-night-800/60 hover:text-white'),
]) }} @if ($active) aria-current="page" @endif>
    @if ($icon)
        <x-icon :name="$icon" class="h-[18px] w-[18px] {{ $active ? 'text-accent-400' : '' }}" />
    @endif
    {{ $slot }}
</a>
