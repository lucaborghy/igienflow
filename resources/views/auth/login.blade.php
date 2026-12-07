<x-guest-layout>
    <x-slot name="title">{{ __('Accedi') }}</x-slot>
    <x-slot name="subtitle">{{ __('Bentornato. Inserisci email e password del tuo account.') }}</x-slot>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
        @csrf

        <x-field name="email" type="email" :label="__('Email')" required autofocus autocomplete="username" />

        <div>
            <div class="flex items-center justify-between gap-3">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Password dimenticata?') }}</a>
                @endif
            </div>
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-3">
            <input id="remember_me" type="checkbox" name="remember" class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
            <span class="text-sm text-night-700">{{ __('Ricordami su questo dispositivo') }}</span>
        </label>

        <x-primary-button class="w-full">{{ __('Accedi') }}</x-primary-button>
    </form>

    <x-slot name="footer">
        @if (Route::has('register'))
            {{ __('La tua impresa non ha ancora un account?') }}
            <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Prova gratis') }}</a>
        @endif
    </x-slot>
</x-guest-layout>
