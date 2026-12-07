@php
    [$patronMonth, $patronDay] = $site->patron_day ? array_map('intval', explode('-', $site->patron_day)) : [null, null];
@endphp

@csrf

<div class="flex flex-col gap-8">
    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Indirizzo') }}</h2>

        <x-field name="name" :label="__('Nome della sede')" :value="$site->name" required autofocus :help="__('Come la chiamate in ufficio, es. «Uffici piano terra» o «Condominio via Roma 12».')" />
        <x-field name="address" :label="__('Indirizzo')" :value="$site->address" required />

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <x-field name="city" :label="__('Comune')" :value="$site->city" required />
            </div>
            <x-field name="postal_code" :label="__('CAP')" :value="$site->postal_code" inputmode="numeric" maxlength="5" />
            <x-field name="province" :label="__('Provincia')" :value="$site->province" maxlength="2" placeholder="ME" />
        </div>

        <fieldset>
            <legend class="text-sm font-medium text-night-700">{{ __('Santo patrono del comune') }}</legend>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('Serve per gestire il giorno festivo locale nella pianificazione.') }}</p>
            <div class="mt-1.5 grid max-w-sm grid-cols-2 gap-3">
                <div>
                    <label for="patron_day_number" class="sr-only">{{ __('Giorno') }}</label>
                    <input id="patron_day_number" name="patron_day_number" type="number" min="1" max="31" placeholder="{{ __('Giorno') }}"
                           value="{{ old('patron_day_number', $patronDay) }}"
                           class="block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500">
                </div>
                <div>
                    <label for="patron_month" class="sr-only">{{ __('Mese') }}</label>
                    <select id="patron_month" name="patron_month"
                            class="block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500">
                        <option value="">{{ __('Mese') }}</option>
                        @foreach (App\Models\Site::MONTHS as $number => $month)
                            <option value="{{ $number }}" @selected((int) old('patron_month', $patronMonth) === $number)>{{ $month }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <x-input-error :messages="array_merge($errors->get('patron_day_number'), $errors->get('patron_month'))" class="mt-2" />
        </fieldset>
    </section>

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Accesso') }}</h2>

        <div class="grid max-w-sm grid-cols-2 gap-3">
            <x-field name="access_from" type="time" :label="__('Accesso dalle')" :value="$site->access_from ? substr($site->access_from, 0, 5) : null" />
            <x-field name="access_to" type="time" :label="__('alle')" :value="$site->access_to ? substr($site->access_to, 0, 5) : null" />
        </div>

        <x-textarea-field name="access_notes" :label="__('Note di accesso')" :value="$site->access_notes" placeholder="{{ __('Citofono, codice allarme da chiedere al referente, parcheggio…') }}" />
        <x-textarea-field name="keys_notes" :label="__('Chiavi')" :value="$site->keys_notes" placeholder="{{ __('Chi ha le chiavi e dove sono custodite') }}" />

        <label for="is_archived" class="inline-flex items-center gap-3">
            <input id="is_archived" type="checkbox" name="is_archived" value="1" @checked(old('is_archived', $site->status === 'archived'))
                   class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
            <span class="text-sm text-night-700">{{ __('Sede archiviata (non più servita)') }}</span>
        </label>
    </section>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ $cancelUrl }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
    <x-primary-button>{{ __('Salva') }}</x-primary-button>
</div>
