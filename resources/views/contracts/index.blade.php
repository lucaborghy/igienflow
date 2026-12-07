@php
    $tabLabels = ['attivi' => __('Attivi'), 'bozze' => __('Bozze'), 'sospesi' => __('Sospesi'), 'cessati' => __('Cessati')];
@endphp

<x-app-layout>
    <x-page-header :title="__('Contratti')" :description="__('Un contratto per sede: condizioni economiche, quando si va e cosa si fa.')">
        @can('create', App\Models\Contract::class)
            <x-slot name="actions">
                <a href="{{ route('contracts.create') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-accent-400 px-5 text-sm font-semibold text-night transition hover:bg-accent-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 focus-visible:ring-offset-2">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Nuovo contratto') }}
                </a>
            </x-slot>
        @endcan
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-end justify-between gap-4 border-b border-slate-200">
        <nav aria-label="{{ __('Filtra per stato') }}" class="flex gap-6">
            @foreach ($tabLabels as $key => $label)
                <a href="{{ route('contracts.index', array_filter(['stato' => $key === 'attivi' ? null : $key, 'q' => $search ?: null])) }}"
                   @if ($tab === $key) aria-current="page" @endif
                   class="-mb-px border-b-2 pb-3 text-sm {{ $tab === $key ? 'border-night font-semibold text-night' : 'border-transparent font-medium text-slate-500 hover:text-night' }}">
                    {{ $label }} <span class="font-medium {{ $tab === $key ? 'text-slate-500' : '' }}">{{ $tabs[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('contracts.index') }}" role="search" class="mb-3 flex w-full max-w-sm items-center gap-2 sm:w-auto">
            @if ($tab !== 'attivi')
                <input type="hidden" name="stato" value="{{ $tab }}">
            @endif
            <label for="q" class="sr-only">{{ __('Cerca contratti') }}</label>
            <input id="q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Numero, cliente, sede…') }}"
                   class="h-11 w-full rounded-xl border-slate-200 bg-white text-sm text-night shadow-sm placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500">
            <x-secondary-button type="submit">{{ __('Cerca') }}</x-secondary-button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] border-separate border-spacing-y-2 text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500">
                    <th class="px-5 font-medium">{{ __('Contratto') }}</th>
                    <th class="px-5 font-medium">{{ __('Cliente e sede') }}</th>
                    <th class="px-5 font-medium">{{ __('Condizioni') }}</th>
                    <th class="px-5 font-medium">{{ __('Dal') }}</th>
                    <th class="px-5 font-medium">{{ __('Stato') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($contracts as $contract)
                    <tr class="bg-white">
                        <td class="rounded-l-[10px] px-5 py-3.5">
                            <a href="{{ route('contracts.show', $contract) }}" class="font-semibold text-night hover:text-emerald-700 hover:underline">{{ $contract->number }}</a>
                            <div class="mt-0.5 text-slate-500">{{ trans_choice(':count regola di visita|:count regole di visita', $contract->visit_rules_count, ['count' => $contract->visit_rules_count]) }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium">{{ $contract->site->client->name }}</div>
                            <div class="mt-0.5 text-slate-500">{{ $contract->site->name }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium">{{ $contract->billing_mode->label() }}</div>
                            <div class="mt-0.5 text-slate-500">{{ $contract->priceSummary() }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $contract->starts_on->format('d/m/Y') }}</td>
                        <td class="rounded-r-[10px] px-5 py-3.5">
                            <x-badge :variant="$contract->status->badge()" dot>{{ $contract->status->label() }}</x-badge>
                        </td>
                    </tr>
                @empty
                    <tr class="bg-white">
                        <td colspan="5" class="rounded-[10px] px-5 py-10 text-center text-slate-500">
                            @if ($search !== '')
                                {{ __('Nessun contratto trovato per ":q".', ['q' => $search]) }}
                            @elseif ($tab === 'attivi')
                                {{ __('Nessun contratto attivo. Crea un contratto e attivalo quando è completo.') }}
                            @else
                                {{ __('Nessun contratto in questo stato.') }}
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $contracts->links() }}</div>
</x-app-layout>
