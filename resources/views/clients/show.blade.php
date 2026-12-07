@php
    $canEdit = Auth::user()->can('update', $client);
    $billingCity = trim(collect([$client->billing_postal_code, $client->billing_city])->filter()->implode(' ').($client->billing_province ? " ({$client->billing_province})" : ''));
@endphp

<x-app-layout>
    <x-back-link :href="route('clients.index')">{{ __('Clienti') }}</x-back-link>

    <x-page-header :title="$client->name" :description="$client->type->label().($client->is_active ? '' : ' · '.__('archiviato'))">
        @if ($canEdit)
            <x-slot name="actions">
                <a href="{{ route('clients.edit', $client) }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-night shadow-sm hover:bg-canvas">
                    <x-icon name="pencil" class="h-4 w-4" />
                    {{ __('Modifica') }}
                </a>
                <a href="{{ route('clients.sites.create', $client) }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-accent-400 px-5 text-sm font-semibold text-night transition hover:bg-accent-300">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Nuova sede') }}
                </a>
            </x-slot>
        @endif
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="flex flex-col gap-6 xl:col-span-2">
            {{-- Sedi --}}
            <section aria-labelledby="sedi-title">
                <h2 id="sedi-title" class="mb-2 font-display text-lg font-semibold">{{ __('Sedi') }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] border-separate border-spacing-y-2 text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-500">
                                <th class="px-5 font-medium">{{ __('Sede') }}</th>
                                <th class="px-5 font-medium">{{ __('Ambienti') }}</th>
                                <th class="px-5 font-medium">{{ __('Superficie') }}</th>
                                <th class="px-5 font-medium">{{ __('Stato') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($client->sites as $site)
                                <tr class="bg-white">
                                    <td class="rounded-l-[10px] px-5 py-3.5">
                                        <a href="{{ route('sites.show', $site) }}" class="font-semibold text-night hover:text-emerald-700 hover:underline">{{ $site->name }}</a>
                                        <div class="mt-0.5 text-slate-500">{{ $site->fullAddress() }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ $site->areas_count }}</td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ $site->areas_sum_square_meters ? number_format((float) $site->areas_sum_square_meters, 0, ',', '.').' mq' : '—' }}</td>
                                    <td class="rounded-r-[10px] px-5 py-3.5">
                                        @if ($site->isActive())
                                            <x-badge variant="success" dot>{{ __('Attiva') }}</x-badge>
                                        @else
                                            <x-badge dot>{{ __('Archiviata') }}</x-badge>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr class="bg-white">
                                    <td colspan="4" class="rounded-[10px] px-5 py-8 text-center text-slate-500">
                                        {{ __('Nessuna sede. Aggiungi la prima sede dove si svolgono le pulizie.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Referenti --}}
            <section aria-labelledby="referenti-title">
                <h2 id="referenti-title" class="mb-2 font-display text-lg font-semibold">{{ __('Referenti') }}</h2>
                <x-card class="p-0">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($client->contacts as $contact)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                                <div>
                                    <div class="flex items-center gap-2 font-semibold">
                                        {{ $contact->name }}
                                        @if ($contact->is_primary)
                                            <x-badge variant="success">{{ __('Principale') }}</x-badge>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-sm text-slate-500">
                                        {{ collect([$contact->role, $contact->email, $contact->phone])->filter()->implode(' · ') }}
                                    </div>
                                </div>
                                @if ($canEdit)
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('contacts.edit', $contact) }}" aria-label="{{ __('Modifica :name', ['name' => $contact->name]) }}"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-canvas hover:text-night">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('contacts.destroy', $contact) }}"
                                              onsubmit="return confirm('{{ __('Eliminare questo referente?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="{{ __('Elimina :name', ['name' => $contact->name]) }}"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-600">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </li>
                        @empty
                            <li class="px-5 py-6 text-center text-sm text-slate-500">{{ __('Nessun referente.') }}</li>
                        @endforelse
                    </ul>

                    @if ($canEdit)
                        <form method="POST" action="{{ route('clients.contacts.store', $client) }}" class="border-t border-slate-100 bg-canvas/60 px-5 py-5">
                            @csrf
                            <h3 class="mb-3 text-sm font-semibold">{{ __('Aggiungi un referente') }}</h3>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <x-field name="name" id="contact-name" :label="__('Nome e cognome')" required />
                                <x-field name="role" id="contact-role" :label="__('Ruolo')" placeholder="{{ __('es. Amministratore') }}" />
                                <x-field name="email" id="contact-email" type="email" :label="__('Email')" />
                                <x-field name="phone" id="contact-phone" type="tel" :label="__('Telefono')" />
                            </div>
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                                <label for="contact-primary" class="inline-flex items-center gap-3">
                                    <input id="contact-primary" type="checkbox" name="is_primary" value="1"
                                           class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                                    <span class="text-sm text-night-700">{{ __('Referente principale') }}</span>
                                </label>
                                <x-secondary-button type="submit">{{ __('Aggiungi referente') }}</x-secondary-button>
                            </div>
                        </form>
                    @endif
                </x-card>
            </section>
        </div>

        {{-- Dati di fatturazione --}}
        <aside aria-labelledby="dati-title">
            <h2 id="dati-title" class="mb-2 font-display text-lg font-semibold">{{ __('Dati di fatturazione') }}</h2>
            <x-card>
                <dl class="flex flex-col gap-4 text-sm">
                    @foreach ([
                        __('Partita IVA') => $client->vat_number,
                        __('Codice fiscale') => $client->tax_code,
                        __('Codice SDI') => $client->sdi_code,
                        __('PEC') => $client->pec,
                        __('Email') => $client->email,
                        __('Telefono') => $client->phone,
                        __('Indirizzo') => collect([$client->billing_address, $billingCity])->filter()->implode(', '),
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words font-medium">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($client->notes)
                    <div class="mt-5 border-t border-slate-100 pt-4 text-sm">
                        <div class="text-xs font-medium text-slate-500">{{ __('Note interne') }}</div>
                        <p class="mt-1 whitespace-pre-line">{{ $client->notes }}</p>
                    </div>
                @endif
            </x-card>
        </aside>
    </div>
</x-app-layout>
