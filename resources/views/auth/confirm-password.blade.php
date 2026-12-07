<x-guest-layout>
    <x-slot name="title">{{ __('Conferma la password') }}</x-slot>
    <x-slot name="subtitle">{{ __('Stai entrando in un\'area protetta: inserisci di nuovo la tua password per continuare.') }}</x-slot>

    <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-5">
        @csrf

        <x-field name="password" type="password" :label="__('Password')" required autofocus autocomplete="current-password" />

        <x-primary-button class="w-full">{{ __('Conferma') }}</x-primary-button>
    </form>
</x-guest-layout>
