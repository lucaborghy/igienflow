@php
    $selectedMembers = collect(old('members', $memberIds))->map(fn ($id) => (string) $id)->all();
    $selectedLeader = old('leader_id', $leaderId);
@endphp

@csrf

<div class="flex flex-col gap-6">
    <x-field name="name" :label="__('Nome della squadra')" :value="$team->name" required autofocus />

    <fieldset>
        <legend class="text-sm font-medium text-night-700">{{ __('Colore nel calendario') }}</legend>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach (App\Models\Team::COLORS as $index => $color)
                <label class="relative">
                    <input type="radio" name="color" value="{{ $color }}" class="peer sr-only" @checked(old('color', $team->color) === $color)>
                    <span class="sr-only">{{ __('Colore :n', ['n' => $index + 1]) }}</span>
                    <span class="block h-11 w-11 cursor-pointer rounded-xl ring-2 ring-transparent ring-offset-2 peer-checked:ring-night peer-focus-visible:ring-accent-500" style="background-color: {{ $color }}" aria-hidden="true"></span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('color')" class="mt-2" />
    </fieldset>

    <fieldset>
        <legend class="text-sm font-medium text-night-700">{{ __('Membri e capo squadra') }}</legend>
        <p class="mt-0.5 text-xs text-slate-500">{{ __('Spunta chi fa parte della squadra e indica il capo squadra.') }}</p>

        @if ($employees->isEmpty())
            <p class="mt-3 rounded-xl bg-canvas px-4 py-3 text-sm text-slate-600">
                {{ __('Non ci sono dipendenti attivi.') }}
                <a href="{{ route('employees.create') }}" class="font-semibold text-emerald-700 hover:underline">{{ __('Aggiungi un dipendente') }}</a>
            </p>
        @else
            <ul class="mt-3 divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200">
                @foreach ($employees as $employee)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <label class="inline-flex items-center gap-3">
                            <input type="checkbox" name="members[]" value="{{ $employee->id }}" @checked(in_array((string) $employee->id, $selectedMembers, true))
                                   class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                            <span class="text-sm font-medium">{{ $employee->fullName() }}</span>
                            @unless ($employee->is_active)
                                <x-badge>{{ __('non attivo') }}</x-badge>
                            @endunless
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                            <input type="radio" name="leader_id" value="{{ $employee->id }}" @checked((string) $selectedLeader === (string) $employee->id)
                                   class="h-4 w-4 border-slate-300 text-accent-500 focus:ring-accent-500">
                            {{ __('Capo squadra') }}
                        </label>
                    </li>
                @endforeach
            </ul>
        @endif
        <x-input-error :messages="array_merge($errors->get('members'), $errors->get('members.*'), $errors->get('leader_id'))" class="mt-2" />
    </fieldset>

    @if ($team->exists)
        <label for="is_active" class="inline-flex items-center gap-3">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $team->is_active))
                   class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
            <span class="text-sm text-night-700">{{ __('Squadra attiva') }}</span>
        </label>
    @endif
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ route('teams.index') }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
    <x-primary-button>{{ __('Salva') }}</x-primary-button>
</div>
