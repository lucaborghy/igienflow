<x-guest-layout>
    <h1 class="font-display text-xl font-bold text-night">{{ __('Benvenuto in :app', ['app' => config('app.name')]) }}</h1>
    <p class="mt-2 text-sm text-slate-600">
        {{ __(':company ti ha invitato ad accedere. Scegli la tua password per completare l\'account.', ['company' => $companyName]) }}
    </p>

    <form method="POST" action="{{ route('invitations.accept.store', $token) }}" class="mt-6 flex flex-col gap-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" :value="$invitation->email" disabled />
        </div>

        <x-field name="name" :label="__('Nome e cognome')" :value="$suggestedName" required autofocus autocomplete="name" />
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" :label="__('Conferma password')" required autocomplete="new-password" />

        <x-primary-button class="mt-2 w-full">{{ __('Crea il mio account') }}</x-primary-button>
    </form>
</x-guest-layout>
