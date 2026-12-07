<x-app-layout>
    <x-back-link :href="route('clients.show', $client)">{{ $client->name }}</x-back-link>
    <x-page-header :title="__('Nuova sede')" :description="$client->name" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('clients.sites.store', $client) }}">
            @include('sites.partials.form', ['cancelUrl' => route('clients.show', $client)])
        </form>
    </x-card>
</x-app-layout>
