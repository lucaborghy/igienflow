@php
    $months = App\Models\Site::MONTHS;
    $dayNames = ['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'];
    $weekEnd = $weekStart->addDays(6);
    $weekLabel = $weekStart->month === $weekEnd->month
        ? $weekStart->day.' – '.$weekEnd->day.' '.$months[$weekEnd->month].' '.$weekEnd->year
        : $weekStart->day.' '.$months[$weekStart->month].' – '.$weekEnd->day.' '.$months[$weekEnd->month].' '.$weekEnd->year;
    $viewLabels = ['squadre' => __('Per squadra'), 'operatori' => __('Per operatore'), 'sedi' => __('Per sede')];
    $link = fn (array $params) => route('calendar.index', array_merge(['settimana' => $weekStart->toDateString(), 'vista' => $view], $params));
    $today = now()->toDateString();
@endphp

<x-app-layout>
    <x-page-header :title="__('Calendario')" :description="$total === 0
        ? __('Nessun intervento in questa settimana.')
        : trans_choice(':count intervento|:count interventi', $total, ['count' => $total]).($needsReview > 0 ? ' · '.trans_choice(':count da verificare|:count da verificare', $needsReview, ['count' => $needsReview]) : '')
            .(count($conflicts) > 0 ? ' · '.trans_choice(':count con conflitti|:count con conflitti', count($conflicts), ['count' => count($conflicts)]) : '')">
        <x-slot name="actions">
            @can('create', App\Models\Intervention::class)
                <a href="{{ route('interventions.create', ['data' => $weekStart->max(now()->startOfDay())->toDateString()]) }}"
                   class="inline-flex h-11 items-center gap-2 rounded-xl bg-night px-4 text-sm font-semibold text-white shadow-sm hover:bg-night-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __('Intervento extra') }}
                </a>
            @endcan
            <div class="flex items-center gap-1">
                <a href="{{ $link(['settimana' => $weekStart->subWeek()->toDateString()]) }}" aria-label="{{ __('Settimana precedente') }}"
                   class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-night shadow-sm hover:bg-canvas">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </a>
                <a href="{{ $link(['settimana' => now()->toDateString()]) }}" class="inline-flex h-11 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-night shadow-sm hover:bg-canvas">{{ __('Oggi') }}</a>
                <a href="{{ $link(['settimana' => $weekStart->addWeek()->toDateString()]) }}" aria-label="{{ __('Settimana successiva') }}"
                   class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-night shadow-sm hover:bg-canvas">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div>
        </x-slot>
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-end justify-between gap-4 border-b border-slate-200">
        <h2 class="mb-3 font-display text-xl font-semibold">{{ $weekLabel }}</h2>
        <nav aria-label="{{ __('Raggruppa il calendario') }}" class="flex gap-6">
            @foreach ($viewLabels as $key => $label)
                <a href="{{ $link(['vista' => $key]) }}" @if ($view === $key) aria-current="page" @endif
                   class="-mb-px border-b-2 pb-3 text-sm {{ $view === $key ? 'border-night font-semibold text-night' : 'border-transparent font-medium text-slate-500 hover:text-night' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    @if ($rows->isEmpty())
        <x-card class="text-center text-sm text-slate-500">
            @if ($view === 'squadre')
                {{ __('Nessuna squadra attiva.') }}
                @can('create', App\Models\Team::class)
                    <a href="{{ route('teams.create') }}" class="font-semibold text-emerald-700 hover:underline">{{ __('Crea una squadra') }}</a>
                @endcan
            @else
                {{ __('Nessun intervento in questa settimana. Gli interventi nascono dai contratti attivi.') }}
            @endif
        </x-card>
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70">
            <table class="w-full min-w-[1040px] table-fixed border-collapse text-sm">
                <thead>
                    <tr>
                        <th scope="col" class="w-48 border-b border-slate-200 px-4 py-3 text-left text-xs font-medium text-slate-500"><span class="sr-only">{{ $viewLabels[$view] }}</span></th>
                        @foreach ($days as $index => $day)
                            <th scope="col" class="border-b border-l border-slate-200 px-3 py-3 text-left {{ $day->toDateString() === $today ? 'bg-accent-50' : '' }}">
                                <span class="text-xs font-medium text-slate-500">{{ $dayNames[$index] }}</span>
                                <span class="ms-1 font-display text-base font-semibold {{ $day->toDateString() === $today ? 'text-emerald-700' : 'text-night' }}">{{ $day->day }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="border-b border-slate-100 px-4 py-3 text-left align-top">
                                <div class="flex items-center gap-2 font-semibold">
                                    @if ($row['color'])
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $row['color'] }}" aria-hidden="true"></span>
                                    @endif
                                    <span class="truncate">{{ $row['label'] }}</span>
                                </div>
                                @if ($row['sublabel'])
                                    <div class="mt-0.5 truncate text-xs font-normal text-slate-500">{{ $row['sublabel'] }}</div>
                                @endif
                            </th>
                            @foreach ($days as $day)
                                <td class="border-b border-l border-slate-100 p-1.5 align-top {{ $day->toDateString() === $today ? 'bg-accent-50/40' : '' }}">
                                    <div class="flex flex-col gap-1.5">
                                        @foreach ($row['cells'][$day->toDateString()] ?? [] as $intervention)
                                            @php($status = $intervention->status)
                                            @php($cellConflicts = $conflicts[$intervention->id] ?? [])
                                            <a href="{{ route('interventions.show', $intervention) }}"
                                               @if ($cellConflicts) title="{{ implode(' ', $cellConflicts) }}" @endif
                                               class="block rounded-lg px-2 py-1.5 text-xs ring-1 transition hover:ring-2 hover:ring-accent-500
                                                      {{ $cellConflicts ? 'bg-red-50 ring-red-300' : ($status === App\Enums\InterventionStatus::NeedsReview ? 'bg-amber-50 ring-amber-300' : 'bg-white ring-slate-200') }}
                                                      {{ $status === App\Enums\InterventionStatus::Cancelled ? 'opacity-60 line-through' : '' }}">
                                                <span class="flex items-center gap-1.5 font-semibold text-night">
                                                    @if ($intervention->team && $view !== 'squadre')
                                                        <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $intervention->team->color }}" aria-hidden="true"></span>
                                                    @endif
                                                    {{ $intervention->planned_start->format('H:i') }}
                                                    @if ($intervention->isExtra())
                                                        <span class="font-normal text-sky-700">· {{ __('extra') }}</span>
                                                    @elseif ($intervention->isMoved())
                                                        <span class="font-normal text-amber-700" title="{{ $intervention->holiday_adjusted ? __('Spostato per festività') : __('Spostato a mano') }}">· {{ __('spostato') }}</span>
                                                    @endif
                                                </span>
                                                <span class="mt-0.5 block truncate text-slate-700">{{ $view === 'sedi' ? ($intervention->team?->name ?? __('Da assegnare')) : $intervention->site->name }}</span>
                                                @if ($view !== 'sedi')
                                                    <span class="block truncate text-slate-500">{{ $intervention->site->client->name }}</span>
                                                @endif
                                                @if ($cellConflicts)
                                                    <span class="mt-0.5 block font-semibold text-red-700">{{ trans_choice(':count conflitto|:count conflitti', count($cellConflicts), ['count' => count($cellConflicts)]) }}</span>
                                                    <span class="sr-only">{{ implode(' ', $cellConflicts) }}</span>
                                                @endif
                                                @if ($status === App\Enums\InterventionStatus::NeedsReview)
                                                    <span class="sr-only">{{ __('Da verificare') }}</span>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-50 ring-1 ring-amber-300" aria-hidden="true"></span>{{ __('Da verificare: senza squadra o operatori, oppure festivo senza giorno utile vicino') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-red-50 ring-1 ring-red-300" aria-hidden="true"></span>{{ __('Conflitto: operatore assente o impegnato altrove nello stesso orario') }}</span>
            <span>{{ __('«spostato»: per una festività o a mano') }}</span>
            <span>{{ __('«extra»: intervento aggiunto a mano') }}</span>
        </p>
    @endif
</x-app-layout>
