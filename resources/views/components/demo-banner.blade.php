{{-- Striscia "versione dimostrativa": compare solo con DEMO_MODE attivo. --}}
@if (config('demo.enabled'))
    <div {{ $attributes->merge(['class' => 'bg-amber-100 px-4 py-2 text-center text-sm text-amber-950']) }} role="note">
        <span class="font-semibold">{{ __('Versione dimostrativa') }}</span>
        · {{ __('progetto di portfolio, non usare dati reali di persone o aziende.') }}
        @if (config('demo.repository_url'))
            <a href="{{ config('demo.repository_url') }}" class="font-semibold underline hover:no-underline" rel="noopener" target="_blank">{{ __('Codice su GitHub') }}</a>
        @endif
        @if (config('demo.case_study_url'))
            · <a href="{{ config('demo.case_study_url') }}" class="font-semibold underline hover:no-underline" rel="noopener" target="_blank">{{ __('Caso studio') }}</a>
        @endif
    </div>
@endif
