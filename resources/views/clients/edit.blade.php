<x-app-layout>
    <x-back-link :href="route('clients.show', $client)">{{ $client->name }}</x-back-link>
    <x-page-header :title="__('Modifica cliente')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('clients.update', $client) }}">
            @method('PUT')
            @include('clients.partials.form', ['cancelUrl' => route('clients.show', $client)])
        </form>
    </x-card>
</x-app-layout>
