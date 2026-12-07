@php
    $canEdit = Auth::user()->can('update', $site);
    $accessHours = $site->access_from && $site->access_to
        ? __('dalle :from alle :to', ['from' => substr($site->access_from, 0, 5), 'to' => substr($site->access_to, 0, 5)])
        : null;
@endphp

<x-app-layout>
    <x-back-link :href="route('clients.show', $site->client)">{{ $site->client->name }}</x-back-link>

    <x-page-header :title="$site->name" :description="$site->fullAddress()">
        @if ($canEdit)
            <x-slot name="actions">
                <a href="{{ route('sites.edit', $site) }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-night shadow-sm hover:bg-canvas">
                    <x-icon name="pencil" class="h-4 w-4" />
                    {{ __('Modifica sede') }}
                </a>
            </x-slot>
        @endif
    </x-page-header>

    @unless ($site->isActive())
        <div class="mb-6 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            {{ __('Questa sede è archiviata: non verrà proposta nei nuovi contratti.') }}
        </div>
    @endunless

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Ambienti --}}
        <section aria-labelledby="ambienti-title" class="xl:col-span-2">
            <div class="mb-2 flex items-baseline justify-between gap-3">
                <h2 id="ambienti-title" class="font-display text-lg font-semibold">{{ __('Ambienti') }}</h2>
                @if ($site->areas->isNotEmpty())
                    <span class="text-sm text-slate-500">
                        {{ trans_choice(':count ambiente|:count ambienti', $site->areas->count(), ['count' => $site->areas->count()]) }}
                        @if ($totalSquareMeters > 0) · {{ number_format((float) $totalSquareMeters, 0, ',', '.') }} mq @endif
                    </span>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] border-separate border-spacing-y-2 text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-500">
                            <th class="px-5 font-medium">{{ __('Ambiente') }}</th>
                            <th class="px-5 font-medium">{{ __('Tipo') }}</th>
                            <th class="px-5 font-medium">{{ __('Piano') }}</th>
                            <th class="px-5 font-medium">{{ __('Mq') }}</th>
                            <th class="px-5"><span class="sr-only">{{ __('Azioni') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($site->areas as $area)
                            <tr class="bg-white">
                                <td class="rounded-l-[10px] px-5 py-3.5">
                                    <div class="font-semibold">{{ $area->name }}</div>
                                    @if ($area->notes)
                                        <div class="mt-0.5 text-slate-500">{{ $area->notes }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($area->type)
                                        <x-badge>{{ $area->type->label() }}</x-badge>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $area->floor ?? '—' }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $area->square_meters !== null ? number_format((float) $area->square_meters, 0, ',', '.') : '—' }}</td>
                                <td class="rounded-r-[10px] px-5 py-3.5 text-right">
                                    @if ($canEdit)
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('areas.edit', $area) }}" aria-label="{{ __('Modifica :name', ['name' => $area->name]) }}"
                                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-canvas hover:text-night">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <form method="POST" action="{{ route('areas.destroy', $area) }}" onsubmit="return confirm('{{ __('Eliminare questo ambiente?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="{{ __('Elimina :name', ['name' => $area->name]) }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="bg-white">
                                <td colspan="5" class="rounded-[10px] px-5 py-8 text-center text-slate-500">
                                    {{ __('Nessun ambiente. Gli ambienti servono per indicare nel contratto cosa si pulisce e dove.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($canEdit)
                <x-card class="mt-2">
                    <form method="POST" action="{{ route('sites.areas.store', $site) }}">
                        @csrf
                        <h3 class="mb-3 text-sm font-semibold">{{ __('Aggiungi un ambiente') }}</h3>
                        @include('areas.partials.fields', ['area' => null, 'prefix' => 'new-area-'])
                        <div class="mt-4 flex justify-end">
                            <x-secondary-button type="submit">
                                <x-icon name="plus" class="h-4 w-4" />
                                {{ __('Aggiungi ambiente') }}
                            </x-secondary-button>
                        </div>
                    </form>
                </x-card>
            @endif
        </section>

        {{-- Accesso --}}
        <aside aria-labelledby="accesso-title">
            <h2 id="accesso-title" class="mb-2 font-display text-lg font-semibold">{{ __('Accesso alla sede') }}</h2>
            <x-card>
                <dl class="flex flex-col gap-4 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ __('Orari consentiti') }}</dt>
                        <dd class="mt-0.5 font-medium">{{ $accessHours ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ __('Santo patrono') }}</dt>
                        <dd class="mt-0.5 font-medium">{{ $site->patronDayLabel() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ __('Note di accesso') }}</dt>
                        <dd class="mt-0.5 whitespace-pre-line">{{ $site->access_notes ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ __('Chiavi') }}</dt>
                        <dd class="mt-0.5 whitespace-pre-line">{{ $site->keys_notes ?: '—' }}</dd>
                    </div>
                </dl>
            </x-card>
        </aside>
    </div>
</x-app-layout>
