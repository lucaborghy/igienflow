<x-guest-layout>
    <x-slot name="title">{{ __('Scegli una nuova password') }}</x-slot>
    <x-slot name="subtitle">{{ __('Dopo il salvataggio potrai accedere con la nuova password.') }}</x-slot>

    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-field name="email" type="email" :label="__('Email')" :value="$request->email" required autocomplete="username" />
        <x-field name="password" type="password" :label="__('Nuova password')" required autofocus autocomplete="new-password"
                 :help="__('Almeno 8 caratteri.')" />
        <x-field name="password_confirmation" type="password" :label="__('Conferma la nuova password')" required autocomplete="new-password" />

        <x-primary-button class="w-full">{{ __('Salva la nuova password') }}</x-primary-button>
    </form>
</x-guest-layout>
