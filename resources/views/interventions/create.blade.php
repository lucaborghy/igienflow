<x-app-layout>
    <x-back-link :href="route('calendar.index', ['settimana' => $intervention->planned_start->toDateString()])">{{ __('Calendario') }}</x-back-link>
    <x-page-header :title="__('Nuovo intervento extra')" :description="__('Una visita fuori dalla ricorrenza: una pulizia straordinaria, un recupero, una richiesta del cliente.')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('interventions.store') }}">
            @include('interventions.partials.form')
        </form>
    </x-card>
</x-app-layout>
