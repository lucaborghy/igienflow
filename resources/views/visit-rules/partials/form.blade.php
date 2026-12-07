@php
    $recurrence = $visitRule->recurrence();
    $frequency = old('frequency', $recurrence['frequency']);
    $days = old('days', $recurrence['days']);
    $selectClass = 'mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500';
    $selectedEmployees = collect(old('employees', $visitRule->exists ? $visitRule->employees->modelKeys() : []))->map(fn ($id) => (string) $id)->all();
@endphp

@csrf

<div class="flex flex-col gap-8" x-data="{ frequency: @js($frequency) }">
    <section class="flex flex-col gap-5">
        <x-field name="name" :label="__('Nome (facoltativo)')" :value="$visitRule->name" placeholder="{{ __('es. Pulizia serale') }}" maxlength="255" />

        <fieldset>
            <legend class="text-sm font-medium text-night-700">{{ __('Ricorrenza') }}</legend>
            <div class="mt-2 flex gap-2">
                @foreach (['weekly' => __('Settimanale'), 'monthly' => __('Mensile')] as $value => $label)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl px-4 py-3 text-sm ring-1 ring-slate-200 has-[:checked]:bg-accent-50 has-[:checked]:font-semibold has-[:checked]:ring-2 has-[:checked]:ring-accent-500">
                        <input type="radio" name="frequency" value="{{ $value }}" x-model="frequency" @checked($frequency === $value)
                               class="h-4 w-4 border-slate-300 text-accent-500 focus:ring-accent-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div x-show="frequency === 'weekly'" class="flex flex-col gap-4">
            <fieldset>
                <legend class="text-sm font-medium text-night-700">{{ __('Giorni') }}</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach (App\Models\VisitRule::WEEKDAYS_SHORT as $code => $label)
                        <label class="relative">
                            <input type="checkbox" name="days[]" value="{{ $code }}" class="peer sr-only" @checked(in_array($code, $days, true))>
                            <span class="flex h-11 w-14 cursor-pointer items-center justify-center rounded-xl text-sm font-semibold ring-1 ring-slate-200 peer-checked:bg-night peer-checked:text-white peer-checked:ring-night peer-focus-visible:ring-2 peer-focus-visible:ring-accent-500">{{ $label }}</span>
                            <span class="sr-only">{{ App\Models\VisitRule::WEEKDAYS[$code] }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="array_merge($errors->get('days'), $errors->get('days.*'))" class="mt-2" />
            </fieldset>

            <div class="max-w-xs">
                <x-input-label for="interval" :value="__('Ripeti')" />
                <select id="interval" name="interval" class="{{ $selectClass }}">
                    @foreach (range(1, 4) as $n)
                        <option value="{{ $n }}" @selected((int) old('interval', $recurrence['interval']) === $n)>{{ $n === 1 ? __('ogni settimana') : __('ogni :n settimane', ['n' => $n]) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div x-show="frequency === 'monthly'" class="max-w-xs">
            <x-input-label for="month_day" :value="__('Giorno del mese')" />
            <select id="month_day" name="month_day" class="{{ $selectClass }}">
                @foreach (range(1, 28) as $day)
                    <option value="{{ $day }}" @selected((int) old('month_day', $recurrence['month_day']) === $day)>{{ $day }}</option>
                @endforeach
                <option value="-1" @selected((int) old('month_day', $recurrence['month_day']) === -1)>{{ __('Ultimo giorno del mese') }}</option>
            </select>
            <p class="mt-1.5 text-xs text-slate-500">{{ __('Fino al 28 per avere la visita ogni mese, anche a febbraio.') }}</p>
            <x-input-error :messages="$errors->get('month_day')" class="mt-2" />
        </div>
    </section>

    <section class="grid grid-cols-1 gap-5 sm:grid-cols-4">
        <x-field name="start_time" type="time" :label="__('Ora di inizio')" :value="substr((string) $visitRule->start_time, 0, 5)" required />
        <div>
            <x-input-label for="duration_minutes" :value="__('Durata')" />
            <select id="duration_minutes" name="duration_minutes" class="{{ $selectClass }}">
                @foreach ([30, 45, 60, 90, 120, 150, 180, 240, 300, 360, 480] as $minutes)
                    <option value="{{ $minutes }}" @selected((int) old('duration_minutes', $visitRule->duration_minutes) === $minutes)>{{ App\Models\VisitRule::formatDuration($minutes) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('duration_minutes')" class="mt-2" />
        </div>
        <x-field name="starts_on" type="date" :label="__('Dal')" :value="$visitRule->starts_on?->format('Y-m-d')" required />
        <x-field name="ends_on" type="date" :label="__('Al (facoltativo)')" :value="$visitRule->ends_on?->format('Y-m-d')" />
    </section>

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Chi va') }}</h2>
        <p class="-mt-3 text-sm text-slate-500">{{ __('Valori proposti per ogni visita: potrai cambiarli sui singoli interventi.') }}</p>

        <div class="max-w-sm">
            <x-input-label for="default_team_id" :value="__('Squadra')" />
            <select id="default_team_id" name="default_team_id" class="{{ $selectClass }}">
                <option value="">{{ __('Nessuna squadra') }}</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected(old('default_team_id', $visitRule->default_team_id) === $team->id)>{{ $team->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('default_team_id')" class="mt-2" />
        </div>

        @if ($employees->isNotEmpty())
            <fieldset>
                <legend class="text-sm font-medium text-night-700">{{ __('Operatori (in alternativa o in aggiunta alla squadra)') }}</legend>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($employees as $employee)
                        <label class="inline-flex items-center gap-3 rounded-xl px-3 py-2 ring-1 ring-slate-200">
                            <input type="checkbox" name="employees[]" value="{{ $employee->id }}" @checked(in_array((string) $employee->id, $selectedEmployees, true))
                                   class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                            <span class="text-sm">{{ $employee->fullName() }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="array_merge($errors->get('employees'), $errors->get('employees.*'))" class="mt-2" />
            </fieldset>
        @endif

        <label for="is_active" class="inline-flex items-center gap-3">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $visitRule->is_active))
                   class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
            <span class="text-sm text-night-700">{{ __('Regola attiva') }}</span>
        </label>
    </section>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ route('contracts.show', $contract) }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
    <x-primary-button>{{ __('Salva') }}</x-primary-button>
</div>
