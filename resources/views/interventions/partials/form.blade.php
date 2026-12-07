@php
    $selectClass = 'mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500';
    $creating = ! $intervention->exists;
    $selectedEmployees = collect(old('employees', $creating ? [] : $intervention->assignees->modelKeys()))->map(fn ($id) => (string) $id)->all();
    $selectedTeam = old('team_id', $intervention->team_id);
@endphp

@csrf

<div class="flex flex-col gap-8" x-data="{ site: @js((string) old('site_id', $intervention->site_id)) }">
    @if ($creating)
        <section class="flex flex-col gap-5">
            <h2 class="font-display text-base font-semibold">{{ __('Dove') }}</h2>

            <div>
                <x-input-label for="site_id" :value="__('Sede')" />
                <select id="site_id" name="site_id" x-model="site" required class="{{ $selectClass }}">
                    <option value="">{{ __('Scegli la sede') }}</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected(old('site_id', $intervention->site_id) === $site->id)>{{ $site->client->name }} · {{ $site->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('site_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="contract_id" :value="__('Contratto (facoltativo)')" />
                <select id="contract_id" name="contract_id" class="{{ $selectClass }}" aria-describedby="contract_id-help">
                    <option value="">{{ __('Fuori contratto') }}</option>
                    @foreach ($contracts as $contract)
                        <option value="{{ $contract->id }}" x-show="site === @js($contract->site_id)" x-bind:disabled="site !== @js($contract->site_id)"
                                @selected(old('contract_id') === $contract->id)>{{ __('Contratto :number', ['number' => $contract->number]) }}</option>
                    @endforeach
                </select>
                <p id="contract_id-help" class="mt-1.5 text-xs text-slate-500">{{ __('Collegalo al contratto se l\'extra va fatturato insieme al canone.') }}</p>
                <x-input-error :messages="$errors->get('contract_id')" class="mt-2" />
            </div>
        </section>
    @endif

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-base font-semibold">{{ __('Quando') }}</h2>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <x-field name="date" type="date" :label="__('Data')" :value="$intervention->planned_start?->toDateString()" required />
            <x-field name="start_time" type="time" :label="__('Ora di inizio')" :value="$intervention->planned_start?->format('H:i')" required />
            <x-field name="planned_minutes" type="number" :label="__('Durata (minuti)')" :value="$intervention->planned_minutes" min="15" max="720" step="15" required />
        </div>
    </section>

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-base font-semibold">{{ __('Chi va') }}</h2>

        <div>
            <x-input-label for="team_id" :value="__('Squadra')" />
            <select id="team_id" name="team_id" class="{{ $selectClass }}">
                <option value="">{{ __('Nessuna squadra') }}</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected($selectedTeam === $team->id)>{{ $team->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('team_id')" class="mt-2" />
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
    </section>

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-base font-semibold">{{ __('Dettagli') }}</h2>

        @if ($creating)
            <x-textarea-field name="activities" :label="__('Attività da svolgere (una per riga)')" rows="4" placeholder="{{ __('es. Lavaggio vetrate esterne') }}" />
            <x-field name="extra_price" :label="__('Prezzo dell\'extra (facoltativo)')" inputmode="decimal" placeholder="0,00"
                     :help="__('Importo in euro da fatturare per questo intervento.')" />
        @endif

        <x-textarea-field name="notes" :label="__('Note per gli operatori')" :value="$intervention->notes" rows="3" maxlength="2000" />
    </section>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ $creating ? route('calendar.index') : route('interventions.show', $intervention) }}"
       class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
    <x-primary-button>{{ $creating ? __('Crea intervento') : __('Salva modifiche') }}</x-primary-button>
</div>
