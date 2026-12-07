<x-guest-layout>
    <x-slot name="title">{{ __('Benvenuto in :app', ['app' => config('app.name')]) }}</x-slot>
    <x-slot name="subtitle">{{ __(':company ti ha invitato ad accedere. Scegli la tua password per completare l\'account.', ['company' => $companyName]) }}</x-slot>

    <form method="POST" action="{{ route('invitations.accept.store', $token) }}" class="flex flex-col gap-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" :value="$invitation->email" disabled />
        </div>

        <x-field name="name" :label="__('Nome e cognome')" :value="$suggestedName" required autofocus autocomplete="name" />
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password" :help="__('Almeno 8 caratteri.')" />
        <x-field name="password_confirmation" type="password" :label="__('Conferma password')" required autocomplete="new-password" />

        <x-primary-button class="w-full">{{ __('Crea il mio account') }}</x-primary-button>
    </form>
</x-guest-layout>
