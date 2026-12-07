<x-app-layout>
    <x-back-link :href="route('contracts.show', $contract)">{{ __('Contratto :number', ['number' => $contract->number]) }}</x-back-link>
    <x-page-header :title="__('Modifica regola di visita')" :description="$contract->site->client->name.' · '.$contract->site->name" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('visit-rules.update', $visitRule) }}">
            @method('PUT')
            @include('visit-rules.partials.form')
        </form>
    </x-card>
</x-app-layout>
