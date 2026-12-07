<x-app-layout>
    <x-back-link :href="route('contracts.index')">{{ __('Contratti') }}</x-back-link>
    <x-page-header :title="__('Nuovo contratto')" :description="__('Il contratto nasce in bozza: lo attivi quando hai aggiunto regole di visita e attività.')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('contracts.store') }}">
            @include('contracts.partials.form', ['cancelUrl' => route('contracts.index')])
        </form>
    </x-card>
</x-app-layout>
