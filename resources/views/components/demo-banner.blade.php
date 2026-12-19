{{-- Striscia "versione di prova": compare solo con DEMO_MODE attivo. --}}
@if (config('demo.enabled'))
    <div {{ $attributes->merge(['class' => 'bg-amber-100 px-4 py-2 text-center text-sm text-amber-950']) }} role="note">
        <span class="font-semibold">{{ __('Versione di prova') }}</span>
        · {{ __('provalo gratis per 30 giorni con dati di esempio, non usare dati reali di persone o aziende.') }}
        @if (config('demo.waitlist.enabled'))
            {{ __('Ti serve un gestionale su misura?') }}
            <a href="{{ url('/') }}#su-misura" class="font-semibold underline hover:no-underline">{{ __('Parliamone') }}</a>
        @endif
    </div>
@endif
