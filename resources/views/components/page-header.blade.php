@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end justify-between gap-4']) }}>
    <div class="flex flex-col gap-2">
        <h1 class="font-display text-3xl font-bold tracking-tight text-night sm:text-[34px]">{{ $title }}</h1>
        @if ($description)
            <p class="text-[15px] text-slate-600">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
