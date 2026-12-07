<x-guest-layout>
    <x-slot name="title">{{ __('Invito non valido') }}</x-slot>

    <p class="text-sm leading-relaxed text-slate-600">
        {{ __('Questo invito è scaduto, è già stato usato o è stato annullato. Chiedi al tuo titolare di inviartene uno nuovo.') }}
    </p>
    <a href="{{ route('login') }}" class="mt-6 inline-flex h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-night shadow-sm hover:bg-canvas">{{ __('Vai al login') }}</a>
</x-guest-layout>
