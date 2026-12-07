<x-app-layout>
    <x-back-link :href="route('teams.index')">{{ __('Squadre') }}</x-back-link>
    <x-page-header :title="__('Nuova squadra')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('teams.store') }}">
            @include('teams.partials.form')
        </form>
    </x-card>
</x-app-layout>
