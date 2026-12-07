<x-app-layout>
    <x-back-link :href="route('contracts.show', $contract)">{{ __('Contratto :number', ['number' => $contract->number]) }}</x-back-link>
    <x-page-header :title="__('Modifica contratto')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('contracts.update', $contract) }}">
            @method('PUT')
            @include('contracts.partials.form', ['cancelUrl' => route('contracts.show', $contract)])
        </form>
    </x-card>
</x-app-layout>
