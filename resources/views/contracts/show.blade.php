@php
    $canEdit = Auth::user()->can('update', $contract);
    $canChangeStatus = Auth::user()->can('changeStatus', $contract);
    $site = $contract->site;
    $areaNames = $site->areas->pluck('name', 'id');
    $trash = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>';
@endphp

<x-app-layout>
    <x-back-link :href="route('contracts.index')">{{ __('Contratti') }}</x-back-link>

    <x-page-header :title="__('Contratto :number', ['number' => $contract->number])">
        <x-slot name="actions">
            <x-badge :variant="$contract->status->badge()" dot>{{ $contract->status->label() }}</x-badge>

            @if ($canChangeStatus)
                @foreach ($contract->status->transitions() as $next)
                    <form method="POST" action="{{ route('contracts.status.update', $contract) }}"
                          @if ($next === App\Enums\ContractStatus::Terminated) onsubmit="return confirm('{{ __('Terminare il contratto? Non sarà più modificabile.') }}')" @endif>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        @if ($next === App\Enums\ContractStatus::Active)
                            <x-primary-button>{{ $next->actionLabel() }}</x-primary-button>
                        @elseif ($next === App\Enums\ContractStatus::Terminated)
                            <x-danger-button>{{ $next->actionLabel() }}</x-danger-button>
                        @else
                            <x-secondary-button type="submit">{{ $next->actionLabel() }}</x-secondary-button>
                        @endif
                    </form>
                @endforeach
            @endif

            @if ($canEdit)
                <a href="{{ route('contracts.edit', $contract) }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-night shadow-sm hover:bg-canvas">
                    <x-icon name="pencil" class="h-4 w-4" />
                    {{ __('Modifica') }}
                </a>
            @endif
        </x-slot>
    </x-page-header>

    <x-input-error :messages="$errors->get('status')" class="-mt-2 mb-6" />

    <p class="-mt-4 mb-6 text-[15px] text-slate-600">
        <a href="{{ route('clients.show', $site->client) }}" class="font-semibold text-night hover:underline">{{ $site->client->name }}</a>
        · <a href="{{ route('sites.show', $site) }}" class="hover:underline">{{ $site->name }}</a>, {{ $site->fullAddress() }}
    </p>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="flex flex-col gap-6 xl:col-span-2">
            {{-- Regole di visita --}}
            <section aria-labelledby="visite-title">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 id="visite-title" class="font-display text-lg font-semibold">{{ __('Quando si va') }}</h2>
                    @if ($canEdit)
                        <a href="{{ route('contracts.visit-rules.create', $contract) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                            <x-icon name="plus" class="h-4 w-4" />
                            {{ __('Aggiungi regola di visita') }}
                        </a>
                    @endif
                </div>
                <x-card class="p-0">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($contract->visitRules as $rule)
                            <li class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                                <div class="text-sm">
                                    <div class="flex flex-wrap items-center gap-2 font-semibold">
                                        {{ $rule->name ?: __('Visita') }}
                                        @unless ($rule->is_active)
                                            <x-badge>{{ __('non attiva') }}</x-badge>
                                        @endunless
                                    </div>
                                    <div class="mt-0.5 text-slate-600">{{ ucfirst($rule->describe()) }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-slate-500">
                                        @if ($rule->defaultTeam)
                                            <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                                <span class="h-2 w-2 rounded-full" style="background-color: {{ $rule->defaultTeam->color }}" aria-hidden="true"></span>
                                                {{ $rule->defaultTeam->name }}
                                            </span>
                                        @endif
                                        @foreach ($rule->employees as $employee)
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $employee->fullName() }}</span>
                                        @endforeach
                                        @if (! $rule->defaultTeam && $rule->employees->isEmpty())
                                            <span class="text-xs">{{ __('Nessuna squadra o operatore predefinito') }}</span>
                                        @endif
                                        <span class="text-xs">· {{ __('dal :date', ['date' => $rule->starts_on->format('d/m/Y')]) }}@if ($rule->ends_on) {{ __('al :date', ['date' => $rule->ends_on->format('d/m/Y')]) }}@endif</span>
                                    </div>
                                </div>
                                @if ($canEdit)
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('visit-rules.edit', $rule) }}" aria-label="{{ __('Modifica regola di visita') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-canvas hover:text-night">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('visit-rules.destroy', $rule) }}" onsubmit="return confirm('{{ __('Eliminare questa regola di visita?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="{{ __('Elimina regola di visita') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600">{!! $trash !!}</button>
                                        </form>
                                    </div>
                                @endif
                            </li>
                        @empty
                            <li class="px-5 py-6 text-center text-sm text-slate-500">{{ __('Nessuna regola di visita. Indica in quali giorni e a che ora si va nella sede.') }}</li>
                        @endforelse
                    </ul>
                </x-card>
            </section>

            {{-- Attività per ambiente --}}
            <section aria-labelledby="attivita-title">
                <h2 id="attivita-title" class="mb-2 font-display text-lg font-semibold">{{ __('Cosa si fa') }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] border-separate border-spacing-y-2 text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-500">
                                <th class="px-5 font-medium">{{ __('Attività') }}</th>
                                <th class="px-5 font-medium">{{ __('Frequenza') }}</th>
                                <th class="px-5 font-medium">{{ __('Minuti') }}</th>
                                <th class="px-5"><span class="sr-only">{{ __('Azioni') }}</span></th>
                            </tr>
                        </thead>
                        @forelse ($tasksByArea as $areaKey => $tasks)
                            <tbody>
                                <tr>
                                    <th colspan="4" scope="rowgroup" class="px-5 pb-0 pt-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        {{ $areaKey === 'site' ? __('Intera sede') : ($areaNames[$areaKey] ?? __('Ambiente')) }}
                                    </th>
                                </tr>
                                @foreach ($tasks as $task)
                                    <tr class="bg-white">
                                        <td class="rounded-l-[10px] px-5 py-3">
                                            <div class="font-semibold">{{ $task->activity->name }}</div>
                                            @if ($task->visitRule || $task->notes)
                                                <div class="mt-0.5 text-slate-500">
                                                    {{ collect([$task->visitRule ? __('solo :rule', ['rule' => $task->visitRule->name ?: __('nella regola indicata')]) : null, $task->notes])->filter()->implode(' · ') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-slate-600">{{ $task->frequencyLabel() }}</td>
                                        <td class="px-5 py-3 text-slate-600">{{ $task->estimated_minutes ?? '—' }}</td>
                                        <td class="rounded-r-[10px] px-5 py-3 text-right">
                                            @if ($canEdit)
                                                <div class="flex items-center justify-end gap-1">
                                                    <a href="{{ route('tasks.edit', $task) }}" aria-label="{{ __('Modifica :name', ['name' => $task->activity->name]) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-canvas hover:text-night">
                                                        <x-icon name="pencil" class="h-4 w-4" />
                                                    </a>
                                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" aria-label="{{ __('Togli :name', ['name' => $task->activity->name]) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600">{!! $trash !!}</button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @empty
                            <tbody>
                                <tr class="bg-white">
                                    <td colspan="4" class="rounded-[10px] px-5 py-8 text-center text-slate-500">
                                        {{ __('Nessuna attività. Aggiungi cosa si pulisce in ogni ambiente e con che frequenza.') }}
                                    </td>
                                </tr>
                            </tbody>
                        @endforelse
                    </table>
                </div>

                @if ($canEdit)
                    <x-card class="mt-2">
                        <form method="POST" action="{{ route('contracts.tasks.store', $contract) }}">
                            @csrf
                            <h3 class="mb-3 text-sm font-semibold">{{ __('Aggiungi un\'attività') }}</h3>
                            @include('contract-tasks.partials.fields', ['task' => null, 'prefix' => 'new-task-'])
                            <div class="mt-4 flex justify-end">
                                <x-secondary-button type="submit">
                                    <x-icon name="plus" class="h-4 w-4" />
                                    {{ __('Aggiungi attività') }}
                                </x-secondary-button>
                            </div>
                        </form>
                    </x-card>
                @endif
            </section>
        </div>

        {{-- Prossimi interventi e condizioni --}}
        <aside class="flex flex-col gap-6">
            <section aria-labelledby="prossimi-title">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 id="prossimi-title" class="font-display text-lg font-semibold">{{ __('Prossimi interventi') }}</h2>
                    @if ($upcoming->isNotEmpty())
                        <a href="{{ route('calendar.index', ['settimana' => $upcoming->first()->planned_start->toDateString(), 'vista' => 'sedi']) }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Calendario') }}</a>
                    @endif
                </div>
                <x-card class="p-0">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($upcoming as $intervention)
                            <li>
                                <a href="{{ route('interventions.show', $intervention) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-canvas">
                                    <span>
                                        <span class="font-semibold">{{ $intervention->planned_start->format('d/m') }}</span>
                                        <span class="text-slate-500">{{ $intervention->planned_start->format('H:i') }}</span>
                                        @if ($intervention->holiday_adjusted)
                                            <span class="text-xs text-amber-700">· {{ __('spostato') }}</span>
                                        @endif
                                    </span>
                                    @if ($intervention->status !== App\Enums\InterventionStatus::Planned)
                                        <x-badge :variant="$intervention->status->badge()">{{ $intervention->status->label() }}</x-badge>
                                    @elseif ($intervention->team)
                                        <span class="text-xs text-slate-500">{{ $intervention->team->name }}</span>
                                    @endif
                                </a>
                            </li>
                        @empty
                            <li class="px-5 py-5 text-center text-sm text-slate-500">
                                {{ $contract->status === App\Enums\ContractStatus::Active
                                    ? __('Nessun intervento nelle prossime settimane.')
                                    : __('Gli interventi compaiono quando il contratto è attivo.') }}
                            </li>
                        @endforelse
                    </ul>
                </x-card>
            </section>

        <section aria-labelledby="condizioni-title">
            <h2 id="condizioni-title" class="mb-2 font-display text-lg font-semibold">{{ __('Condizioni') }}</h2>
            <x-card>
                <dl class="flex flex-col gap-4 text-sm">
                    @foreach ([
                        __('Fatturazione') => $contract->billing_mode->label(),
                        __('Importi') => $contract->priceSummary(),
                        __('Durata') => $contract->ends_on
                            ? __('dal :from al :to', ['from' => $contract->starts_on->format('d/m/Y'), 'to' => $contract->ends_on->format('d/m/Y')])
                            : __('dal :from, a tempo indeterminato', ['from' => $contract->starts_on->format('d/m/Y')]),
                        __('Rinnovo') => $contract->auto_renew ? __('tacito') : __('non automatico'),
                        __('Preavviso disdetta') => $contract->notice_days !== null ? trans_choice(':count giorno|:count giorni', $contract->notice_days, ['count' => $contract->notice_days]) : null,
                        __('Giorni festivi') => $contract->holiday_policy->label(),
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($contract->notes)
                    <div class="mt-5 border-t border-slate-100 pt-4 text-sm">
                        <div class="text-xs font-medium text-slate-500">{{ __('Note') }}</div>
                        <p class="mt-1 whitespace-pre-line">{{ $contract->notes }}</p>
                    </div>
                @endif

                @if ($canEdit && $contract->status === App\Enums\ContractStatus::Draft)
                    <form method="POST" action="{{ route('contracts.destroy', $contract) }}" class="mt-5 border-t border-slate-100 pt-4" onsubmit="return confirm('{{ __('Eliminare questa bozza?') }}')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700">{{ __('Elimina bozza') }}</button>
                    </form>
                @endif
            </x-card>
        </section>
        </aside>
    </div>
</x-app-layout>
