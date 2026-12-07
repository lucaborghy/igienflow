<x-app-layout>
    <x-page-header :title="__('Modifica attività')" :description="$activity->name" />

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('activities.update', $activity) }}">
            @method('PUT')
            @include('activities.partials.form')
        </form>
    </x-card>
</x-app-layout>
