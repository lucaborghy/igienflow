@php
    $units = ['sqm' => __('mq'), 'piece' => __('pezzo'), 'hour' => __('ora')];
    $tabs = ['tutte' => __('Tutte'), 'attive' => __('Attive'), 'disattivate' => __('Disattivate')];
@endphp

<x-app-layout>
    <x-page-header :title="__('Catalogo attività')"
                   :description="__(':count attività · usate nei contratti per dire cosa si fa in ogni ambiente', ['count' => $counts['tutte']])">
        @can('create', App\Models\Activity::class)
            <x-slot name="actions">
                <a href="{{ route('activities.create') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-accent-400 px-5 text-sm font-semibold text-night transition hover:bg-accent-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 focus-visible:ring-offset-2">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Nuova attività') }}
                </a>
            </x-slot>
        @endcan
    </x-page-header>

    <nav aria-label="{{ __('Filtra per stato') }}" class="mb-4 flex gap-6 border-b border-slate-200">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('activities.index', $key === 'tutte' ? [] : ['stato' => $key]) }}"
               @if ($status === $key) aria-current="page" @endif
               class="-mb-px border-b-2 pb-3 text-sm {{ $status === $key ? 'border-night font-semibold text-night' : 'border-transparent font-medium text-slate-500 hover:text-night' }}">
                {{ $label }} <span class="{{ $status === $key ? 'text-slate-500' : '' }} font-medium">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] border-separate border-spacing-y-2 text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500">
                    <th class="px-5 font-medium">{{ __('Attività') }}</th>
                    <th class="px-5 font-medium">{{ __('Unità') }}</th>
                    <th class="px-5 font-medium">{{ __('Min / unità') }}</th>
                    <th class="px-5 font-medium">{{ __('Stato') }}</th>
                    <th class="px-5"><span class="sr-only">{{ __('Azioni') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $activity)
                    <tr class="bg-white">
                        <td class="rounded-l-[10px] px-5 py-3.5">
                            <div class="font-semibold">{{ $activity->name }}</div>
                            @if ($activity->description)
                                <div class="mt-0.5 text-slate-500">{{ $activity->description }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($activity->unit)
                                <x-badge>{{ $units[$activity->unit] ?? $activity->unit }}</x-badge>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $activity->standard_minutes_per_unit ?? '—' }}</td>
                        <td class="px-5 py-3.5">
                            @if ($activity->is_active)
                                <x-badge variant="success" dot>{{ __('Attiva') }}</x-badge>
                            @else
                                <x-badge dot>{{ __('Disattivata') }}</x-badge>
                            @endif
                        </td>
                        <td class="rounded-r-[10px] px-5 py-3.5 text-right">
                            @can('update', $activity)
                                <a href="{{ route('activities.edit', $activity) }}"
                                   aria-label="{{ __('Modifica :name', ['name' => $activity->name]) }}"
                                   class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-canvas hover:text-night focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-500">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr class="bg-white">
                        <td colspan="5" class="rounded-[10px] px-5 py-10 text-center text-slate-500">
                            {{ $status === 'tutte' ? __('Nessuna attività nel catalogo.') : __('Nessuna attività in questo stato.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
