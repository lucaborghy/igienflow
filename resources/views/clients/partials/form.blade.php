@csrf

<div class="flex flex-col gap-8">
    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Dati del cliente') }}</h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <x-input-label for="type" :value="__('Tipo')" />
                <select id="type" name="type" required
                        class="mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500">
                    @foreach (App\Enums\ClientType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $client->type?->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('type')" class="mt-2" />
            </div>
            <div class="sm:col-span-2">
                <x-field name="name" :label="__('Ragione sociale o nome')" :value="$client->name" required autofocus />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-field name="vat_number" :label="__('Partita IVA')" :value="$client->vat_number" inputmode="numeric" maxlength="11" />
            <x-field name="tax_code" :label="__('Codice fiscale')" :value="$client->tax_code" maxlength="16" :help="__('Per condomini ed enti spesso c\'è solo il codice fiscale.')" />
            <x-field name="email" type="email" :label="__('Email')" :value="$client->email" />
            <x-field name="phone" type="tel" :label="__('Telefono')" :value="$client->phone" />
        </div>
    </section>

    <section class="flex flex-col gap-5">
        <h2 class="font-display text-lg font-semibold">{{ __('Fatturazione') }}</h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-field name="sdi_code" :label="__('Codice destinatario SDI')" :value="$client->sdi_code" maxlength="7" />
            <x-field name="pec" type="email" :label="__('PEC')" :value="$client->pec" />
        </div>

        <x-field name="billing_address" :label="__('Indirizzo di fatturazione')" :value="$client->billing_address" />

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <x-field name="billing_city" :label="__('Comune')" :value="$client->billing_city" />
            </div>
            <x-field name="billing_postal_code" :label="__('CAP')" :value="$client->billing_postal_code" inputmode="numeric" maxlength="5" />
            <x-field name="billing_province" :label="__('Provincia')" :value="$client->billing_province" maxlength="2" placeholder="ME" />
        </div>
    </section>

    <section class="flex flex-col gap-5">
        <x-textarea-field name="notes" :label="__('Note interne')" :value="$client->notes" />

        <label for="is_active" class="inline-flex items-center gap-3">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $client->is_active))
                   class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
            <span class="text-sm text-night-700">{{ __('Cliente attivo (deseleziona per archiviarlo)') }}</span>
        </label>
    </section>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
    <a href="{{ $cancelUrl }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">
        {{ __('Annulla') }}
    </a>
    <x-primary-button>{{ __('Salva') }}</x-primary-button>
</div>
