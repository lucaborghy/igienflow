<x-guest-layout>
    <x-slot name="title">{{ __('Conferma la tua email') }}</x-slot>
    <x-slot name="subtitle">{{ __('Ultimo passo prima di iniziare la prova gratuita.') }}</x-slot>

    <div class="flex flex-col gap-5">
        <div class="flex items-start gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-night text-accent-400">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            </span>
            <p class="text-sm leading-relaxed text-slate-600">
                {{ __('Abbiamo inviato un link a') }}
                <span class="font-semibold text-night">{{ Auth::user()->email }}</span>.
                {{ __('Aprilo per attivare l\'account. Se non lo trovi, controlla nella cartella spam o promozioni.') }}
            </p>
        </div>

        @if (session('status') === 'verification-link-sent')
            <x-auth-session-status :status="__('Ti abbiamo inviato un nuovo link di conferma.')" />
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="w-full">{{ __('Invia di nuovo il link') }}</x-primary-button>
        </form>
    </div>

    <x-slot name="footer">
        {{ __('Email sbagliata o account non tuo?') }}
        <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button type="submit" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Esci') }}</button>
        </form>
    </x-slot>
</x-guest-layout>
