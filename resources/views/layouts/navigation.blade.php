@php
    /**
     * Voci della barra laterale. Una voce compare solo se la sua rotta esiste
     * e, quando è indicato 'can', se l'utente ha il permesso: le sezioni delle
     * prossime fasi appaiono da sole quando le loro rotte vengono aggiunte.
     */
    $groups = [
        'Operatività' => [
            ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid'],
            ['route' => 'calendar.index', 'active' => ['calendar.*', 'interventions.*'], 'label' => 'Calendario', 'icon' => 'calendar', 'can' => ['viewAny', App\Models\Intervention::class]],
            ['route' => 'teams.index', 'active' => 'teams.*', 'label' => 'Squadre', 'icon' => 'users', 'can' => ['viewAny', App\Models\Team::class]],
        ],
        'Anagrafiche' => [
            ['route' => 'clients.index', 'active' => ['clients.*', 'sites.*', 'contacts.*', 'areas.*'], 'label' => 'Clienti e sedi', 'icon' => 'building', 'can' => ['viewAny', App\Models\Client::class]],
            ['route' => 'contracts.index', 'active' => ['contracts.*', 'visit-rules.*', 'tasks.*'], 'label' => 'Contratti', 'icon' => 'document', 'can' => ['viewAny', App\Models\Contract::class]],
            ['route' => 'employees.index', 'active' => ['employees.*'], 'label' => 'Dipendenti', 'icon' => 'user', 'can' => ['viewAny', App\Models\Employee::class]],
            ['route' => 'activities.index', 'active' => 'activities.*', 'label' => 'Catalogo attività', 'icon' => 'list', 'can' => ['viewAny', App\Models\Activity::class]],
        ],
    ];

    $visibleGroups = collect($groups)
        ->map(fn (array $items) => collect($items)->filter(
            fn (array $item) => Route::has($item['route'])
                && (! isset($item['can']) || Auth::user()->can(...$item['can']))
        ))
        ->filter(fn ($items) => $items->isNotEmpty());

    $user = Auth::user();
    $initials = collect(explode(' ', $user->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp

<!-- Sfondo scuro dietro la barra laterale su mobile -->
<div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-night/50 lg:hidden" style="display: none;" aria-hidden="true"></div>

<nav aria-label="{{ __('Navigazione principale') }}"
     :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
     class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col gap-7 overflow-y-auto bg-night px-4 py-7 text-slate-300 transition-transform duration-200 lg:static lg:translate-x-0 lg:min-h-screen">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-2.5">
        <svg class="h-6 w-6 text-accent-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
        <span class="font-display text-xl font-bold tracking-tight text-white">{{ config('app.name', 'igienflow') }}</span>
    </a>

    <div class="flex flex-col gap-1">
        @foreach ($visibleGroups as $groupLabel => $items)
            <span class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 {{ $loop->first ? '' : 'pt-4' }}">{{ __($groupLabel) }}</span>

            @foreach ($items as $item)
                <x-sidebar-link :href="route($item['route'])" :active="request()->routeIs(...(array) $item['active'])" :icon="$item['icon']">
                    {{ __($item['label']) }}
                </x-sidebar-link>
            @endforeach
        @endforeach
    </div>

    <div x-data="{ menuOpen: false }" class="relative mt-auto border-t border-night-800 pt-4">
        <button type="button" @click="menuOpen = ! menuOpen" :aria-expanded="menuOpen.toString()" aria-haspopup="true"
                class="flex w-full items-center gap-2.5 rounded-xl px-2.5 py-2 text-left hover:bg-night-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-accent-400 text-sm font-bold text-night">{{ $initials }}</span>
            <span class="flex min-w-0 flex-col">
                <span class="truncate text-sm font-semibold text-white">{{ $user->tenant?->name ?? $user->name }}</span>
                <span class="truncate text-xs text-slate-400">{{ $user->name }} · {{ $user->role?->label() }}</span>
            </span>
        </button>

        <div x-show="menuOpen" @click.outside="menuOpen = false" x-transition style="display: none;"
             class="absolute bottom-full left-0 right-0 mb-2 rounded-xl bg-white py-1.5 text-sm text-night shadow-lg ring-1 ring-black/5">
            <a href="{{ route('profile.edit') }}" class="block px-4 py-2.5 hover:bg-canvas">{{ __('Il mio profilo') }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="block w-full px-4 py-2.5 text-left hover:bg-canvas">{{ __('Esci') }}</button>
            </form>
        </div>
    </div>
</nav>
