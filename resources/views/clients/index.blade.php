@php
    $tabs = ['attivi' => __('Attivi'), 'archiviati' => __('Archiviati')];
@endphp

<x-app-layout>
    <x-page-header :title="__('Clienti')" :description="__('Aziende, condomini ed enti per cui lavori, con le loro sedi.')">
        @can('create', App\Models\Client::class)
            <x-slot name="actions">
                <a href="{{ route('clients.create') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-accent-400 px-5 text-sm font-semibold text-night transition hover:bg-accent-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 focus-visible:ring-offset-2">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Nuovo cliente') }}
                </a>
            </x-slot>
        @endcan
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-end justify-between gap-4 border-b border-slate-200">
        <nav aria-label="{{ __('Filtra per stato') }}" class="flex gap-6">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('clients.index', array_filter(['stato' => $key === 'attivi' ? null : $key, 'q' => $search ?: null])) }}"
                   @if ($status === $key) aria-current="page" @endif
                   class="-mb-px border-b-2 pb-3 text-sm {{ $status === $key ? 'border-night font-semibold text-night' : 'border-transparent font-medium text-slate-500 hover:text-night' }}">
                    {{ $label }} <span class="font-medium {{ $status === $key ? 'text-slate-500' : '' }}">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('clients.index') }}" role="search" class="mb-3 flex w-full max-w-sm items-center gap-2 sm:w-auto">
            @if ($status === 'archiviati')
                <input type="hidden" name="stato" value="archiviati">
            @endif
            <label for="q" class="sr-only">{{ __('Cerca clienti') }}</label>
            <input id="q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Nome, P.IVA, email…') }}"
                   class="h-11 w-full rounded-xl border-slate-200 bg-white text-sm text-night shadow-sm placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500">
            <x-secondary-button type="submit">{{ __('Cerca') }}</x-secondary-button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] border-separate border-spacing-y-2 text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500">
                    <th class="px-5 font-medium">{{ __('Cliente') }}</th>
                    <th class="px-5 font-medium">{{ __('Referente principale') }}</th>
                    <th class="px-5 font-medium">{{ __('Sedi') }}</th>
                    <th class="px-5 font-medium">{{ __('Contatti') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clients as $client)
                    <tr class="bg-white">
                        <td class="rounded-l-[10px] px-5 py-3.5">
                            <a href="{{ route('clients.show', $client) }}" class="font-semibold text-night hover:text-emerald-700 hover:underline">{{ $client->name }}</a>
                            <div class="mt-0.5 text-slate-500">
                                {{ $client->type->label() }}@if ($client->vat_number) · {{ __('P.IVA') }} {{ $client->vat_number }}@endif
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($client->primaryContact)
                                <div class="font-medium">{{ $client->primaryContact->name }}</div>
                                <div class="text-slate-500">{{ $client->primaryContact->role }}</div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <x-badge>{{ trans_choice(':count sede|:count sedi', $client->sites_count, ['count' => $client->sites_count]) }}</x-badge>
                        </td>
                        <td class="rounded-r-[10px] px-5 py-3.5 text-slate-600">
                            {{ $client->email ?? $client->phone ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr class="bg-white">
                        <td colspan="4" class="rounded-[10px] px-5 py-10 text-center text-slate-500">
                            @if ($search !== '')
                                {{ __('Nessun cliente trovato per ":q".', ['q' => $search]) }}
                            @elseif ($status === 'archiviati')
                                {{ __('Nessun cliente archiviato.') }}
                            @else
                                {{ __('Non hai ancora clienti. Inizia aggiungendo il primo.') }}
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $clients->links() }}
    </div>
</x-app-layout>
