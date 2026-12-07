@php
    $selectClass = 'mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500';
    $mode = old('billing_mode', $contract->billing_mode?->value ?? 'fixed');
    $money = fn ($value) => $value !== null ? number_format((float) $value, 2, ',', '') : null;
@endphp

@csrf

<div class="flex flex-col gap-8" x-data="{ mode: @js($mode) }">
    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Sede e durata') }}</h2>

        @if ($contract->exists)
            <div class="rounded-xl bg-canvas px-4 py-3 text-sm">
                <span class="text-slate-500">{{ __('Sede') }}:</span>
                <span class="font-semibold">{{ $contract->site->client->name }} · {{ $contract->site->name }}</span>
            </div>
        @else
            <div>
                <x-input-label for="site_id" :value="__('Sede')" />
                <select id="site_id" name="site_id" required class="{{ $selectClass }}">
                    <option value="">{{ __('Scegli cliente e sede…') }}</option>
                    @foreach ($clients as $client)
                        <optgroup label="{{ $client->name }}">
                            @foreach ($client->sites as $site)
                                <option value="{{ $site->id }}" @selected(old('site_id', $selectedSiteId) === $site->id)>{{ $site->name }} — {{ $site->city }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('site_id')" class="mt-2" />
                @if ($clients->isEmpty())
                    <p class="mt-2 text-sm text-slate-600">
                        {{ __('Non hai ancora sedi attive.') }}
                        <a href="{{ route('clients.create') }}" class="font-semibold text-emerald-700 hover:underline">{{ __('Aggiungi un cliente con la sua sede') }}</a>
                    </p>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <x-field name="number" :label="__('Numero')" :value="$contract->number" required maxlength="30" />
            <x-field name="starts_on" type="date" :label="__('Inizio')" :value="$contract->starts_on?->format('Y-m-d')" required />
            <x-field name="ends_on" type="date" :label="__('Fine (facoltativa)')" :value="$contract->ends_on?->format('Y-m-d')" />
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <x-field name="notice_days" type="number" min="0" max="365" :label="__('Preavviso disdetta (giorni)')" :value="$contract->notice_days" />
            <label for="auto_renew" class="inline-flex items-center gap-3 sm:col-span-2 sm:mt-7">
                <input type="hidden" name="auto_renew" value="0">
                <input id="auto_renew" type="checkbox" name="auto_renew" value="1" @checked(old('auto_renew', $contract->auto_renew))
                       class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                <span class="text-sm text-night-700">{{ __('Rinnovo tacito alla scadenza') }}</span>
            </label>
        </div>
    </section>

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Condizioni economiche') }}</h2>

        <fieldset>
            <legend class="text-sm font-medium text-night-700">{{ __('Modalità di fatturazione') }}</legend>
            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach (App\Enums\BillingMode::cases() as $billingMode)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-3 text-sm ring-1 ring-slate-200 has-[:checked]:bg-accent-50 has-[:checked]:font-semibold has-[:checked]:ring-2 has-[:checked]:ring-accent-500">
                        <input type="radio" name="billing_mode" value="{{ $billingMode->value }}" x-model="mode" @checked($mode === $billingMode->value)
                               class="h-4 w-4 border-slate-300 text-accent-500 focus:ring-accent-500">
                        {{ $billingMode->label() }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('billing_mode')" class="mt-2" />
        </fieldset>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div x-show="mode === 'fixed' || mode === 'mixed'">
                <x-field name="monthly_fee" inputmode="decimal" :label="__('Canone mensile (€)')" :value="$money($contract->monthly_fee)" placeholder="450,00" />
            </div>
            <div x-show="mode === 'hourly' || mode === 'mixed'">
                <x-field name="hourly_rate" inputmode="decimal" :label="__('Tariffa oraria (€)')" :value="$money($contract->hourly_rate)" placeholder="18,00" />
            </div>
            <div x-show="mode === 'per_visit' || mode === 'mixed'">
                <x-field name="visit_price" inputmode="decimal" :label="__('Prezzo a intervento (€)')" :value="$money($contract->visit_price)" placeholder="60,00" />
            </div>
        </div>
        <p x-show="mode === 'mixed'" class="-mt-2 text-xs text-slate-500">{{ __('Canone per il servizio ordinario; tariffa oraria o prezzo a intervento per gli extra.') }}</p>
    </section>

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Giorni festivi') }}</h2>
        <div>
            <x-input-label for="holiday_policy" :value="__('Se una visita cade in un giorno festivo o di chiusura della sede')" />
            <select id="holiday_policy" name="holiday_policy" class="{{ $selectClass }} sm:max-w-md">
                @foreach (App\Enums\HolidayPolicy::cases() as $policy)
                    <option value="{{ $policy->value }}" @selected(old('holiday_policy', $contract->holiday_policy?->value) === $policy->value)>{{ $policy->label() }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('holiday_policy')" class="mt-2" />
        </div>

        <x-textarea-field name="notes" :label="__('Note')" :value="$contract->notes" />
    </section>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ $cancelUrl }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
    <x-primary-button>{{ $contract->exists ? __('Salva') : __('Crea bozza') }}</x-primary-button>
</div>
