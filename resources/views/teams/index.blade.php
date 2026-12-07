<x-app-layout>
    <x-page-header :title="__('Squadre')" :description="__('Gruppi di dipendenti a cui assegnare gli interventi, con il loro capo squadra.')">
        @can('create', App\Models\Team::class)
            <x-slot name="actions">
                <a href="{{ route('teams.create') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-accent-400 px-5 text-sm font-semibold text-night transition hover:bg-accent-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 focus-visible:ring-offset-2">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Nuova squadra') }}
                </a>
            </x-slot>
        @endcan
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
        @forelse ($teams as $team)
            @php($leader = $team->members->firstWhere('pivot.is_leader', true))
            <article class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 {{ $team->is_active ? '' : 'opacity-70' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="h-3.5 w-3.5 shrink-0 rounded-full" style="background-color: {{ $team->color }}" aria-hidden="true"></span>
                        <h2 class="font-display text-lg font-semibold">{{ $team->name }}</h2>
                    </div>
                    @unless ($team->is_active)
                        <x-badge>{{ __('Non attiva') }}</x-badge>
                    @endunless
                </div>

                <p class="text-sm text-slate-600">
                    {{ trans_choice(':count membro|:count membri', $team->members->count(), ['count' => $team->members->count()]) }}
                    · {{ $leader ? __('capo squadra :name', ['name' => $leader->fullName()]) : __('nessun capo squadra') }}
                </p>

                <ul class="flex flex-wrap gap-1.5" aria-label="{{ __('Membri') }}">
                    @foreach ($team->members as $member)
                        <li class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $member->fullName() }}</li>
                    @endforeach
                </ul>

                @can('update', $team)
                    <a href="{{ route('teams.edit', $team) }}" class="mt-auto inline-flex items-center gap-1.5 self-start text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                        <x-icon name="pencil" class="h-4 w-4" />
                        {{ __('Modifica squadra') }}
                    </a>
                @endcan
            </article>
        @empty
            <div class="rounded-2xl bg-white px-5 py-10 text-center text-sm text-slate-500 md:col-span-2 2xl:col-span-3">
                {{ __('Nessuna squadra. Crea la prima e scegli chi ne fa parte.') }}
            </div>
        @endforelse
    </div>
</x-app-layout>
