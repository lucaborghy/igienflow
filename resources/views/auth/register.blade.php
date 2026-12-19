<x-guest-layout>
    <x-slot name="title">{{ config('demo.enabled') ? __('Registra un\'impresa di prova') : __('Registra la tua impresa') }}</x-slot>
    <x-slot name="subtitle">{{ __(':days giorni di prova gratuita con tutte le funzioni incluse.', ['days' => App\Tenancy\RegisterTenant::TRIAL_DAYS]) }}</x-slot>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-8">
        @csrf

        <fieldset class="flex flex-col gap-5">
            <legend class="mb-4 font-display text-base font-semibold">{{ __('L\'impresa') }}</legend>
            <x-field name="company_name" :label="__('Ragione sociale')" required autofocus autocomplete="organization" />
            <x-field name="vat_number" :label="__('Partita IVA')" required inputmode="numeric" maxlength="11" pattern="[0-9]{11}"
                     :help="__('11 cifre, senza il prefisso IT.')" />
        </fieldset>

        <fieldset class="flex flex-col gap-5">
            <legend class="mb-4 font-display text-base font-semibold">{{ __('Il tuo account da titolare') }}</legend>
            <x-field name="name" :label="__('Nome e cognome')" required autocomplete="name" />
            <x-field name="email" type="email" :label="__('Email')" required autocomplete="username"
                     :help="__('Ti invieremo un link per confermarla.')" />
            <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password"
                     :help="__('Almeno 8 caratteri.')" />
            <x-field name="password_confirmation" type="password" :label="__('Conferma password')" required autocomplete="new-password" />
        </fieldset>

        <div>
            <label for="terms" class="inline-flex items-start gap-3">
                <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms')) required
                       class="mt-0.5 h-5 w-5 shrink-0 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                <span class="text-sm text-night-700">
                    @if (config('demo.enabled'))
                        {{ __('Ho letto l\'') }}<a href="{{ route('privacy') }}" class="font-semibold text-emerald-700 underline hover:text-emerald-800" target="_blank">{{ __('informativa privacy') }}</a>{{ __(' e so che Igienflow è una versione di prova: dura :days giorni, poi i dati restano in sola lettura e vengono cancellati dopo altri :retention giorni.', ['days' => App\Tenancy\RegisterTenant::TRIAL_DAYS, 'retention' => config('demo.retention_days')]) }}
                    @else
                        {{ __('Accetto i termini del servizio e l\'accordo sul trattamento dei dati (art. 28 GDPR).') }}
                        <a href="{{ route('privacy') }}" class="font-semibold text-emerald-700 underline hover:text-emerald-800" target="_blank">{{ __('Informativa privacy') }}</a>
                    @endif
                </span>
            </label>
            <x-input-error :messages="$errors->get('terms')" class="mt-2" />
        </div>

        @if (config('demo.trial_list.enabled'))
            {{-- Facoltativa e non preselezionata: chi non la spunta si registra lo stesso. --}}
            <div>
                <label for="marketing_consent" class="inline-flex items-start gap-3">
                    <input id="marketing_consent" type="checkbox" name="marketing_consent" value="1" @checked(old('marketing_consent'))
                           class="mt-0.5 h-5 w-5 shrink-0 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                    <span class="text-sm text-night-700">{{ __('Facoltativo: voglio ricevere via email idee ed esempi su come un gestionale su misura può aiutare la mia impresa, con la possibilità di richiedere un primo confronto gratuito. Ti chiederemo di confermare l\'iscrizione e potrai cancellarti in qualsiasi momento.') }}</span>
                </label>
            </div>
        @endif

        <x-primary-button class="w-full">{{ __('Inizia la prova gratuita') }}</x-primary-button>
    </form>

    <x-slot name="footer">
        {{ __('Hai già un account?') }}
        <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Accedi') }}</a>
    </x-slot>
</x-guest-layout>
