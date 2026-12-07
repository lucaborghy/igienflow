<x-app-layout>
    <x-back-link :href="route('contracts.show', $contract)">{{ __('Contratto :number', ['number' => $contract->number]) }}</x-back-link>
    <x-page-header :title="__('Modifica attività')" :description="$task->activity->name" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('tasks.update', $task) }}">
            @csrf
            @method('PUT')
            @include('contract-tasks.partials.fields', ['task' => $task, 'prefix' => ''])

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('contracts.show', $contract) }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
                <x-primary-button>{{ __('Salva') }}</x-primary-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
