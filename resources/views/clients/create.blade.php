<x-app-layout>
    <x-back-link :href="route('clients.index')">{{ __('Clienti') }}</x-back-link>
    <x-page-header :title="__('Nuovo cliente')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('clients.store') }}">
            @include('clients.partials.form', ['cancelUrl' => route('clients.index')])
        </form>
    </x-card>
</x-app-layout>
