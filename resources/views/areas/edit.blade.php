<x-app-layout>
    <x-back-link :href="route('sites.show', $area->site)">{{ $area->site->name }}</x-back-link>
    <x-page-header :title="__('Modifica ambiente')" :description="$area->name" />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('areas.update', $area) }}">
            @csrf
            @method('PUT')

            @include('areas.partials.fields', ['area' => $area, 'prefix' => ''])

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-6">
                <div class="sm:col-span-5">
                    <x-textarea-field name="notes" :label="__('Note')" :value="$area->notes" rows="2" />
                </div>
                <x-field name="sort_order" type="number" min="0" :label="__('Ordine')" :value="$area->sort_order" />
            </div>

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('sites.show', $area->site) }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-canvas hover:text-night">{{ __('Annulla') }}</a>
                <x-primary-button>{{ __('Salva') }}</x-primary-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
