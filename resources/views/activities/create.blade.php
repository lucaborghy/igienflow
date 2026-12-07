<x-app-layout>
    <x-page-header :title="__('Nuova attività')" :description="__('Aggiungi un\'attività da usare nei contratti.')" />

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('activities.store') }}">
            @include('activities.partials.form')
        </form>
    </x-card>
</x-app-layout>
