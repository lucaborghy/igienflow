<x-app-layout>
    <x-back-link :href="route('sites.show', $site)">{{ $site->name }}</x-back-link>
    <x-page-header :title="__('Modifica sede')" :description="$client->name" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('sites.update', $site) }}">
            @method('PUT')
            @include('sites.partials.form', ['cancelUrl' => route('sites.show', $site)])
        </form>
    </x-card>
</x-app-layout>
