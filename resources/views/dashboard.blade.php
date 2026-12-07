<x-app-layout>
    <x-page-header :title="__('Dashboard')" :description="__('Benvenuto, :name.', ['name' => Auth::user()->name])" />

    <x-card class="max-w-2xl">
        <p class="text-sm text-slate-600">
            {{ __('Per iniziare, controlla il catalogo delle attività: lo userai per definire cosa si fa in ogni ambiente dei tuoi clienti.') }}
        </p>

        @can('viewAny', App\Models\Activity::class)
            <a href="{{ route('activities.index') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                <x-icon name="list" class="h-4 w-4" />
                {{ __('Vai al catalogo attività') }}
            </a>
        @endcan
    </x-card>
</x-app-layout>
