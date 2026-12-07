@use('App\Enums\Role')

@php
    $role = Auth::user()->role;
    $linkClass = 'inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800';
@endphp

<x-app-layout>
    <x-page-header :title="__('Dashboard')" :description="__('Benvenuto, :name.', ['name' => Auth::user()->name])" />

    <x-card class="max-w-2xl">
        @switch($role)
            @case(Role::Owner)
                <p class="text-sm text-slate-600">
                    {{ __('Per iniziare, inserisci i tuoi clienti con le loro sedi e gli ambienti da pulire, poi controlla il catalogo delle attività: ti serviranno per preparare i contratti.') }}
                </p>
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2">
                    <a href="{{ route('clients.index') }}" class="{{ $linkClass }}">
                        <x-icon name="building" class="h-4 w-4" />
                        {{ __('Vai ai clienti') }}
                    </a>
                    <a href="{{ route('activities.index') }}" class="{{ $linkClass }}">
                        <x-icon name="list" class="h-4 w-4" />
                        {{ __('Vai al catalogo attività') }}
                    </a>
                </div>
                @break

            @case(Role::TeamLeader)
                <p class="text-sm text-slate-600">
                    {{ __('Da qui puoi consultare i clienti, le loro sedi con gli ambienti e il catalogo delle attività.') }}
                </p>
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2">
                    <a href="{{ route('clients.index') }}" class="{{ $linkClass }}">
                        <x-icon name="building" class="h-4 w-4" />
                        {{ __('Vai ai clienti') }}
                    </a>
                    <a href="{{ route('activities.index') }}" class="{{ $linkClass }}">
                        <x-icon name="list" class="h-4 w-4" />
                        {{ __('Vai al catalogo attività') }}
                    </a>
                </div>
                @break

            @default
                <p class="text-sm text-slate-600">
                    {{ __('Qui troverai gli interventi che ti verranno assegnati. Per qualsiasi dubbio sul tuo lavoro rivolgiti al tuo capo squadra.') }}
                </p>
        @endswitch
    </x-card>
</x-app-layout>
