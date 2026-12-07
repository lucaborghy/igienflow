@php
    $months = App\Models\Site::MONTHS;
    $dayNames = [1 => 'lunedì', 2 => 'martedì', 3 => 'mercoledì', 4 => 'giovedì', 5 => 'venerdì', 6 => 'sabato', 7 => 'domenica'];
    $dayLabel = fn ($date) => ucfirst($dayNames[$date->dayOfWeekIso]).' '.$date->day.' '.$months[$date->month];
    $hour = now()->hour;
    $greeting = $hour < 13 ? __('Buongiorno') : ($hour < 18 ? __('Buon pomeriggio') : __('Buonasera'));
    $linkClass = 'text-sm font-semibold text-emerald-700 hover:text-emerald-800';
@endphp

<x-app-layout>
    <x-page-header :title="$greeting.', '.Auth::user()->name" :description="$dayLabel($today).' '.$today->year">
        <x-slot name="actions">
            @if ($mode === 'planner')
                @can('viewAny', App\Models\Intervention::class)
                    <a href="{{ route('calendar.index') }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-night shadow-sm hover:bg-canvas">
                        <x-icon name="calendar" class="h-4 w-4" />
                        {{ __('Calendario') }}
                    </a>
                @endcan
                @can('create', App\Models\Intervention::class)
                    <a href="{{ route('interventions.create') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-night px-4 text-sm font-semibold text-white shadow-sm hover:bg-night-800">
                        <x-icon name="plus" class="h-4 w-4" />
                        {{ __('Intervento extra') }}
                    </a>
                @endcan
            @endif
        </x-slot>
    </x-page-header>

    @if ($mode === 'planner')
        {{-- Primi passi (solo titolare, finché non sono completati) --}}
        @if ($setup)
            @php
                $done = collect($setup)->where('done', true)->count();
            @endphp
            <x-card class="mb-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold">{{ __('Primi passi') }}</h2>
                        <p class="mt-0.5 text-sm text-slate-600">{{ __('Per iniziare, inserisci i tuoi clienti e prepara squadre e contratti: il calendario si compilerà da solo.') }}</p>
                    </div>
                    <span class="text-sm font-semibold text-slate-500">{{ __(':done di :total', ['done' => $done, 'total' => count($setup)]) }}</span>
                </div>
                <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                    <div class="h-full rounded-full bg-accent-500" style="width: {{ round($done / count($setup) * 100) }}%"></div>
                </div>
                <ol class="mt-5 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($setup as $step)
                        <li>
                            <a href="{{ $step['route'] }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm ring-1 transition {{ $step['done'] ? 'text-slate-500 ring-slate-100' : 'font-medium ring-slate-200 hover:ring-accent-500' }}">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $step['done'] ? 'bg-accent-500 text-white' : 'ring-1 ring-slate-300' }}">
                                    @if ($step['done'])
                                        <x-icon name="check" class="h-3.5 w-3.5" />
                                    @endif
                                </span>
                                <span class="{{ $step['done'] ? 'line-through' : '' }}">{{ $step['label'] }}</span>
                                <span class="sr-only">{{ $step['done'] ? __('(fatto)') : __('(da fare)') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        @endif

        {{-- Numeri principali --}}
        @php
            $tiles = [
                ['label' => __('Interventi oggi'), 'value' => $stats['today'], 'tone' => 'text-night'],
                ['label' => __('Prossimi 7 giorni'), 'value' => $stats['week'], 'tone' => 'text-night'],
                ['label' => __('Da verificare'), 'value' => $stats['review'], 'tone' => $stats['review'] > 0 ? 'text-amber-600' : 'text-night'],
                ['label' => __('Con conflitti'), 'value' => $stats['conflicts'], 'tone' => $stats['conflicts'] > 0 ? 'text-red-600' : 'text-night'],
            ];
        @endphp
        <dl class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($tiles as $tile)
                <div class="rounded-2xl bg-white px-5 py-4 shadow-sm ring-1 ring-slate-200/70">
                    <dt class="text-sm font-medium text-slate-500">{{ $tile['label'] }}</dt>
                    <dd class="mt-1 font-display text-3xl font-bold {{ $tile['tone'] }}">{{ $tile['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            {{-- Oggi --}}
            <section aria-labelledby="oggi-title" class="xl:col-span-2">
                <div class="mb-2 flex items-center justify-between">
                    <h2 id="oggi-title" class="font-display text-lg font-semibold">{{ __('Oggi') }}</h2>
                    <a href="{{ route('calendar.index') }}" class="{{ $linkClass }}">{{ __('Vai al calendario') }}</a>
                </div>
                <x-card class="p-0">
                    @forelse ($todayInterventions as $intervention)
                        @php
                            $people = $intervention->people();
                        @endphp
                        <a href="{{ route('interventions.show', $intervention) }}" class="flex items-center gap-4 border-b border-slate-100 px-5 py-3.5 last:border-b-0 hover:bg-canvas">
                            <span class="w-24 shrink-0 font-display text-sm font-semibold">{{ $intervention->planned_start->format('H:i') }}–{{ $intervention->plannedEnd()->format('H:i') }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold">{{ $intervention->site->name }}</span>
                                <span class="block truncate text-xs text-slate-500">
                                    {{ $intervention->site->client->name }} ·
                                    {{ $intervention->team?->name ?? ($people->isNotEmpty() ? $people->map->fullName()->join(', ') : __('nessuno assegnato')) }}
                                </span>
                            </span>
                            @if (isset($conflicts[$intervention->id]))
                                <x-badge variant="danger" dot>{{ __('Conflitto') }}</x-badge>
                            @elseif ($intervention->status !== App\Enums\InterventionStatus::Planned)
                                <x-badge :variant="$intervention->status->badge()" dot>{{ $intervention->status->label() }}</x-badge>
                            @endif
                        </a>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">{{ __('Nessun intervento in programma oggi.') }}</p>
                    @endforelse
                </x-card>
            </section>

            {{-- Da sistemare --}}
            <section aria-labelledby="sistemare-title">
                <h2 id="sistemare-title" class="mb-2 font-display text-lg font-semibold">{{ __('Da sistemare') }}</h2>
                <x-card class="p-0">
                    @forelse ($attention as $item)
                        @php
                            $intervention = $item['intervention'];
                        @endphp
                        <a href="{{ route('interventions.show', $intervention) }}" class="flex gap-3 border-b border-slate-100 px-5 py-3.5 last:border-b-0 hover:bg-canvas">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $item['tone'] === 'danger' ? 'bg-red-500' : 'bg-amber-500' }}" aria-hidden="true"></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold">{{ $dayLabel($intervention->planned_start) }}, {{ $intervention->planned_start->format('H:i') }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $intervention->site->name }} · {{ $intervention->site->client->name }}</span>
                                <span class="mt-0.5 block text-xs {{ $item['tone'] === 'danger' ? 'text-red-700' : 'text-amber-700' }}">{{ $item['reason'] }}</span>
                            </span>
                        </a>
                    @empty
                        <p class="flex items-center justify-center gap-2 px-5 py-8 text-center text-sm text-slate-500">
                            <x-icon name="check" class="h-4 w-4 text-emerald-600" />
                            {{ __('Tutto in ordine.') }}
                        </p>
                    @endforelse
                    @if ($attentionTotal > $attention->count())
                        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">{{ __('Altri :count nel calendario.', ['count' => $attentionTotal - $attention->count()]) }}</p>
                    @endif
                </x-card>
            </section>

            {{-- Contratti --}}
            @can('viewAny', App\Models\Contract::class)
                <section aria-labelledby="contratti-title" class="xl:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <h2 id="contratti-title" class="font-display text-lg font-semibold">{{ __('Contratti in scadenza') }}</h2>
                        <a href="{{ route('contracts.index') }}" class="{{ $linkClass }}">{{ __('Tutti i contratti') }}</a>
                    </div>
                    <x-card class="p-0">
                        @forelse ($expiringContracts as $contract)
                            <a href="{{ route('contracts.show', $contract) }}" class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-3.5 last:border-b-0 hover:bg-canvas">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold">{{ $contract->site->client->name }} · {{ $contract->site->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ __('Contratto :number, senza rinnovo automatico', ['number' => $contract->number]) }}</span>
                                </span>
                                <span class="shrink-0 text-sm font-semibold text-amber-700">{{ __('scade il :date', ['date' => $contract->ends_on->format('d/m/Y')]) }}</span>
                            </a>
                        @empty
                            <p class="px-5 py-6 text-center text-sm text-slate-500">{{ __('Nessun contratto in scadenza nei prossimi :days giorni.', ['days' => App\Http\Controllers\DashboardController::EXPIRING_DAYS]) }}</p>
                        @endforelse
                        @if ($draftContracts > 0)
                            <a href="{{ route('contracts.index', ['stato' => 'bozze']) }}" class="block border-t border-slate-100 px-5 py-3 text-xs font-semibold text-slate-600 hover:bg-canvas">
                                {{ trans_choice(':count contratto in bozza da completare e attivare|:count contratti in bozza da completare e attivare', $draftContracts, ['count' => $draftContracts]) }}
                            </a>
                        @endif
                    </x-card>
                </section>
            @endcan

            {{-- Assenze --}}
            <section aria-labelledby="assenze-title">
                <h2 id="assenze-title" class="mb-2 font-display text-lg font-semibold">{{ __('Assenze dei prossimi 7 giorni') }}</h2>
                <x-card class="p-0">
                    @forelse ($absences as $absence)
                        <div class="border-b border-slate-100 px-5 py-3 last:border-b-0">
                            <span class="block text-sm font-semibold">{{ $absence->employee->fullName() }}</span>
                            <span class="block text-xs text-slate-500">
                                {{ $absence->reason->label() }} ·
                                @if ($absence->starts_at->isSameDay($absence->ends_at))
                                    {{ $absence->starts_at->format('d/m') }}
                                @else
                                    {{ __('dal :from al :to', ['from' => $absence->starts_at->format('d/m'), 'to' => $absence->ends_at->format('d/m')]) }}
                                @endif
                            </span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-center text-sm text-slate-500">{{ __('Nessuna assenza registrata.') }}</p>
                    @endforelse
                </x-card>
            </section>
        </div>
    @else
        {{-- Operatore: i propri interventi dei prossimi giorni --}}
        <section aria-labelledby="miei-title" class="max-w-3xl">
            <h2 id="miei-title" class="mb-2 font-display text-lg font-semibold">{{ __('I tuoi prossimi interventi') }}</h2>
            @if ($myInterventions->isEmpty())
                <x-card>
                    <p class="text-sm text-slate-600">
                        {{ $employee
                            ? __('Nei prossimi 7 giorni non hai interventi in programma. Per qualsiasi dubbio rivolgiti al tuo capo squadra.')
                            : __('Qui troverai gli interventi che ti verranno assegnati. Per qualsiasi dubbio sul tuo lavoro rivolgiti al tuo capo squadra.') }}
                    </p>
                </x-card>
            @else
                <div class="flex flex-col gap-5">
                    @foreach ($myInterventions as $date => $items)
                        <div>
                            <h3 class="mb-2 text-sm font-semibold text-slate-500">
                                {{ $date === $today->toDateString() ? __('Oggi') : $dayLabel(Carbon\CarbonImmutable::parse($date)) }}
                            </h3>
                            <x-card class="p-0">
                                @foreach ($items as $intervention)
                                    <div class="border-b border-slate-100 px-5 py-4 last:border-b-0">
                                        <div class="flex items-baseline justify-between gap-3">
                                            <span class="font-display text-base font-semibold">{{ $intervention->planned_start->format('H:i') }}–{{ $intervention->plannedEnd()->format('H:i') }} · {{ $intervention->site->name }}</span>
                                            @if ($intervention->team)
                                                <span class="flex shrink-0 items-center gap-1.5 text-xs text-slate-500">
                                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $intervention->team->color }}" aria-hidden="true"></span>
                                                    {{ $intervention->team->name }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-sm text-slate-600">{{ $intervention->site->fullAddress() }}</p>
                                        @if ($intervention->site->access_notes)
                                            <p class="mt-1 whitespace-pre-line text-xs text-slate-500">{{ $intervention->site->access_notes }}</p>
                                        @endif
                                        @if ($intervention->tasks->isNotEmpty())
                                            <p class="mt-2 text-xs text-slate-600">{{ $intervention->tasks->pluck('activity_name')->unique()->join(', ') }}</p>
                                        @endif
                                        @if ($intervention->notes)
                                            <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">{{ $intervention->notes }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </x-card>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</x-app-layout>
