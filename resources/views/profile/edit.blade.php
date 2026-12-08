<x-app-layout>
    <x-page-header :title="__('Il mio profilo')" />

    @if (Auth::user()->tenant?->isDemo())
        <x-card class="max-w-2xl">
            <p class="text-sm text-slate-600">
                {{ __('Stai usando un accesso demo condiviso: nome, email e password sono gli stessi per tutti i visitatori e non si possono modificare.') }}
            </p>
            @if (Route::has('register'))
                <p class="mt-3 text-sm text-slate-600">
                    {{ __('Per avere un account tuo') }}
                    <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ __('registra un\'impresa di prova') }}</a>.
                </p>
            @endif
        </x-card>
    @else
        <div class="flex max-w-2xl flex-col gap-6">
            <x-card>
                @include('profile.partials.update-profile-information-form')
            </x-card>

            <x-card>
                @include('profile.partials.update-password-form')
            </x-card>

            <x-card>
                @include('profile.partials.delete-user-form')
            </x-card>
        </div>
    @endif
</x-app-layout>
