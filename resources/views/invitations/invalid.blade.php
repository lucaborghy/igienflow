<x-guest-layout>
    <h1 class="font-display text-xl font-bold text-night">{{ __('Invito non valido') }}</h1>
    <p class="mt-2 text-sm text-slate-600">
        {{ __('Questo invito è scaduto, è già stato usato o è stato annullato. Chiedi al tuo titolare di inviartene uno nuovo.') }}
    </p>
    <a href="{{ route('login') }}" class="mt-6 inline-flex text-sm font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Vai al login') }}</a>
</x-guest-layout>
