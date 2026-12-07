<x-guest-layout>
    <x-slot name="title">{{ __('Password dimenticata') }}</x-slot>
    <x-slot name="subtitle">{{ __('Inserisci l\'email del tuo account: ti invieremo un link per sceglierne una nuova.') }}</x-slot>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-field name="email" type="email" :label="__('Email')" required autofocus autocomplete="username" />

        <x-primary-button class="w-full">{{ __('Invia il link') }}</x-primary-button>
    </form>

    <x-slot name="footer">
        <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Torna al login') }}</a>
    </x-slot>
</x-guest-layout>
