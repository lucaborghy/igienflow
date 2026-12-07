<x-app-layout>
    <x-back-link :href="route('employees.show', $employee)">{{ $employee->fullName() }}</x-back-link>
    <x-page-header :title="__('Modifica dipendente')" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('employees.update', $employee) }}">
            @method('PUT')
            @include('employees.partials.form', ['cancelUrl' => route('employees.show', $employee)])
        </form>
    </x-card>
</x-app-layout>
