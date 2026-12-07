<x-app-layout>
    <x-back-link :href="route('teams.index')">{{ __('Squadre') }}</x-back-link>
    <x-page-header :title="__('Modifica squadra')" :description="$team->name" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('teams.update', $team) }}">
            @method('PUT')
            @include('teams.partials.form')
        </form>
    </x-card>
</x-app-layout>
