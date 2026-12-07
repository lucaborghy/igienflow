<x-app-layout>
    <x-back-link :href="route('employees.index')">{{ __('Dipendenti') }}</x-back-link>
    <x-page-header :title="__('Nuovo dipendente')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('employees.store') }}">
            @include('employees.partials.form', ['cancelUrl' => route('employees.index')])
        </form>
    </x-card>
</x-app-layout>
