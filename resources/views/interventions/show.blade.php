@php
    $months = App\Models\Site::MONTHS;
    $dayNames = [1 => 'lunedì', 2 => 'martedì', 3 => 'mercoledì', 4 => 'giovedì', 5 => 'venerdì', 6 => 'sabato', 7 => 'domenica'];
    $start = $intervention->planned_start;
    $dateLabel = ucfirst($dayNames[$start->dayOfWeekIso]).' '.$start->day.' '.$months[$start->month].' '.$start->year;
    $people = $intervention->assignees->merge($intervention->team?->members ?? collect())->unique('id')->sortBy('last_name');
@endphp

<x-app-layout>
    <x-back-link :href="route('calendar.index', ['settimana' => $start->toDateString()])">{{ __('Calendario') }}</x-back-link>

    <x-page-header :title="$intervention->site->name" :description="$dateLabel.', '.$start->format('H:i').' – '.$intervention->plannedEnd()->format('H:i')">
        <x-slot name="actions">
            <x-badge :variant="$intervention->status->badge()" dot>{{ $intervention->status->label() }}</x-badge>
        </x-slot>
    </x-page-header>

    @if ($intervention->holiday_adjusted)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ __('Spostato dal :date per una festività o una chiusura della sede.', ['date' => $intervention->original_date->format('d/m/Y')]) }}
        </div>
    @endif

    @if ($intervention->status === App\Enums\InterventionStatus::NeedsReview)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ $intervention->team === null && $intervention->assignees->isEmpty()
                ? __('Da verificare: non ci sono squadra né operatori assegnati. Indicali nella regola di visita del contratto.')
                : __('Da verificare: cade in un giorno festivo e non c\'era un giorno utile vicino in cui spostarlo.') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section aria-labelledby="attivita-title" class="xl:col-span-2">
            <h2 id="attivita-title" class="mb-2 font-display text-lg font-semibold">{{ __('Attività da svolgere') }}</h2>
            <x-card class="p-0">
                @forelse ($tasksByArea as $area => $tasks)
                    <div class="border-b border-slate-100 px-5 py-4 last:border-b-0">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $area }}</h3>
                        <ul class="mt-2 flex flex-col gap-1.5 text-sm">
                            @foreach ($tasks as $task)
                                <li class="flex items-center justify-between gap-3">
                                    <span class="font-medium">{{ $task->activity_name }}</span>
                                    @if ($task->estimated_minutes)
                                        <span class="text-slate-500">{{ $task->estimated_minutes }} min</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-slate-500">{{ __('Nessuna attività prevista per questa visita.') }}</p>
                @endforelse
            </x-card>
        </section>

        <aside class="flex flex-col gap-6">
            <section aria-labelledby="chi-title">
                <h2 id="chi-title" class="mb-2 font-display text-lg font-semibold">{{ __('Chi va') }}</h2>
                <x-card>
                    @if ($intervention->team)
                        <div class="flex items-center gap-2 text-sm font-semibold">
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $intervention->team->color }}" aria-hidden="true"></span>
                            {{ $intervention->team->name }}
                        </div>
                    @endif
                    <ul class="mt-2 flex flex-col gap-1 text-sm">
                        @forelse ($people as $person)
                            <li>{{ $person->fullName() }}</li>
                        @empty
                            <li class="text-slate-500">{{ __('Nessuno assegnato') }}</li>
                        @endforelse
                    </ul>
                </x-card>
            </section>

            <section aria-labelledby="dove-title">
                <h2 id="dove-title" class="mb-2 font-display text-lg font-semibold">{{ __('Dove') }}</h2>
                <x-card>
                    <dl class="flex flex-col gap-4 text-sm">
                        <div>
                            <dt class="text-xs font-medium text-slate-500">{{ __('Cliente') }}</dt>
                            <dd class="mt-0.5 font-medium"><a href="{{ route('clients.show', $intervention->site->client) }}" class="hover:underline">{{ $intervention->site->client->name }}</a></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500">{{ __('Indirizzo') }}</dt>
                            <dd class="mt-0.5 font-medium"><a href="{{ route('sites.show', $intervention->site) }}" class="hover:underline">{{ $intervention->site->fullAddress() }}</a></dd>
                        </div>
                        @if ($intervention->site->access_notes)
                            <div>
                                <dt class="text-xs font-medium text-slate-500">{{ __('Note di accesso') }}</dt>
                                <dd class="mt-0.5 whitespace-pre-line">{{ $intervention->site->access_notes }}</dd>
                            </div>
                        @endif
                        @if ($intervention->contract)
                            <div>
                                <dt class="text-xs font-medium text-slate-500">{{ __('Contratto') }}</dt>
                                <dd class="mt-0.5 font-medium"><a href="{{ route('contracts.show', $intervention->contract) }}" class="hover:underline">{{ $intervention->contract->number }}</a></dd>
                            </div>
                        @endif
                    </dl>
                </x-card>
            </section>
        </aside>
    </div>
</x-app-layout>
