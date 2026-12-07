@php
    $canEdit = Auth::user()->can('update', $employee);
    $user = $employee->user;
    $invitation = $employee->pendingInvitation;
    $selectClass = 'mt-1.5 block h-11 w-full rounded-xl border-slate-200 bg-white text-night shadow-sm focus:border-accent-500 focus:ring-accent-500';
@endphp

<x-app-layout>
    <x-back-link :href="route('employees.index')">{{ __('Dipendenti') }}</x-back-link>

    <x-page-header :title="$employee->fullName()" :description="$employee->is_active ? null : __('Non più attivo')">
        @if ($canEdit)
            <x-slot name="actions">
                <a href="{{ route('employees.edit', $employee) }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-night shadow-sm hover:bg-canvas">
                    <x-icon name="pencil" class="h-4 w-4" />
                    {{ __('Modifica') }}
                </a>
            </x-slot>
        @endif
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="flex flex-col gap-6 xl:col-span-2">
            {{-- Accesso all'app --}}
            <section aria-labelledby="accesso-title">
                <div class="mb-2 flex items-center gap-3">
                    <h2 id="accesso-title" class="font-display text-lg font-semibold">{{ __('Accesso all\'app') }}</h2>
                    @include('employees.partials.access-badge')
                </div>
                <x-card>
                    @if ($user)
                        <p class="text-sm text-slate-600">{{ __('Accede con :email.', ['email' => $user->email]) }}</p>

                        @if ($canEdit && $user->hasRole(App\Enums\Role::Operator, App\Enums\Role::TeamLeader))
                            <form method="POST" action="{{ route('employees.access.update', $employee) }}" class="mt-4 flex flex-wrap items-end gap-4">
                                @csrf
                                @method('PUT')
                                <div class="w-full max-w-xs">
                                    <x-input-label for="access-role" :value="__('Ruolo')" />
                                    <select id="access-role" name="role" class="{{ $selectClass }}">
                                        @foreach ($invitableRoles as $role)
                                            <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label for="access-active" class="inline-flex h-11 items-center gap-3">
                                    <input type="hidden" name="is_active" value="0">
                                    <input id="access-active" type="checkbox" name="is_active" value="1" @checked($user->is_active)
                                           class="h-5 w-5 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                                    <span class="text-sm text-night-700">{{ __('Può accedere') }}</span>
                                </label>
                                <x-secondary-button type="submit">{{ __('Salva accesso') }}</x-secondary-button>
                            </form>
                        @endif
                    @else
                        @if ($invitation)
                            <p class="text-sm text-slate-600">
                                @if ($invitation->isExpired())
                                    {{ __('L\'invito inviato a :email è scaduto il :date.', ['email' => $invitation->email, 'date' => $invitation->expires_at->format('d/m/Y')]) }}
                                @else
                                    {{ __('Invito inviato a :email come :role, valido fino al :date.', ['email' => $invitation->email, 'role' => mb_strtolower($invitation->role->label()), 'date' => $invitation->expires_at->format('d/m/Y')]) }}
                                @endif
                            </p>
                        @else
                            <p class="text-sm text-slate-600">{{ __('Non ha ancora un accesso. Invitalo: riceverà un\'email per scegliere la sua password.') }}</p>
                        @endif

                        @if ($canEdit && $employee->is_active)
                            <form method="POST" action="{{ route('employees.invitation.store', $employee) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-[1fr_200px_auto] sm:items-end">
                                @csrf
                                <x-field name="email" id="invite-email" type="email" :label="__('Email')" :value="$invitation?->email ?? $employee->email" required />
                                <div>
                                    <x-input-label for="invite-role" :value="__('Ruolo')" />
                                    <select id="invite-role" name="role" class="{{ $selectClass }}">
                                        @foreach ($invitableRoles as $role)
                                            <option value="{{ $role->value }}" @selected(old('role', $invitation?->role?->value) === $role->value)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                                </div>
                                <x-primary-button>{{ $invitation ? __('Invia di nuovo') : __('Invita ad accedere') }}</x-primary-button>
                            </form>

                            @if ($invitation)
                                <form method="POST" action="{{ route('employees.invitation.destroy', $employee) }}" class="mt-3">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700">{{ __('Annulla invito') }}</button>
                                </form>
                            @endif
                        @endif
                    @endif
                </x-card>
            </section>

            {{-- Indisponibilità --}}
            <section aria-labelledby="indisponibilita-title">
                <h2 id="indisponibilita-title" class="mb-2 font-display text-lg font-semibold">{{ __('Ferie e assenze in programma') }}</h2>
                <x-card class="p-0">
                    <ul class="divide-y divide-slate-100">
                        @forelse ($employee->unavailabilities as $unavailability)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm">
                                <div>
                                    <div class="font-semibold">
                                        @if ($unavailability->starts_at->isSameDay($unavailability->ends_at))
                                            {{ $unavailability->starts_at->format('d/m/Y') }}
                                        @else
                                            {{ __('dal :from al :to', ['from' => $unavailability->starts_at->format('d/m/Y'), 'to' => $unavailability->ends_at->format('d/m/Y')]) }}
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-slate-500">{{ collect([$unavailability->reason->label(), $unavailability->notes])->filter()->implode(' · ') }}</div>
                                </div>
                                @if ($canEdit)
                                    <form method="POST" action="{{ route('unavailabilities.destroy', $unavailability) }}" onsubmit="return confirm('{{ __('Eliminare questo periodo?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-semibold text-slate-500 hover:text-red-600">{{ __('Elimina') }}</button>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="px-5 py-6 text-center text-sm text-slate-500">{{ __('Nessuna ferie o assenza in programma.') }}</li>
                        @endforelse
                    </ul>

                    @if ($canEdit)
                        <form method="POST" action="{{ route('employees.unavailabilities.store', $employee) }}" class="border-t border-slate-100 bg-canvas/60 px-5 py-5">
                            @csrf
                            <h3 class="mb-3 text-sm font-semibold">{{ __('Aggiungi un periodo') }}</h3>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <x-field name="starts_on" type="date" :label="__('Dal')" required />
                                <x-field name="ends_on" type="date" :label="__('Al')" required />
                                <div>
                                    <x-input-label for="reason" :value="__('Motivo')" />
                                    <select id="reason" name="reason" class="{{ $selectClass }}">
                                        @foreach ($reasons as $reason)
                                            <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                                <div class="w-full max-w-md">
                                    <x-field name="notes" :label="__('Nota (facoltativa)')" :help="__('Non inserire dati sulla salute: per una malattia basta «Assenza».')" maxlength="255" />
                                </div>
                                <x-secondary-button type="submit">{{ __('Aggiungi periodo') }}</x-secondary-button>
                            </div>
                        </form>
                    @endif
                </x-card>
            </section>
        </div>

        {{-- Dati --}}
        <aside aria-labelledby="dati-title">
            <h2 id="dati-title" class="mb-2 font-display text-lg font-semibold">{{ __('Dati') }}</h2>
            <x-card>
                <dl class="flex flex-col gap-4 text-sm">
                    @foreach ([
                        __('Email') => $employee->email,
                        __('Telefono') => $employee->phone,
                        __('Ore settimanali') => $employee->weekly_hours !== null ? rtrim(rtrim(number_format((float) $employee->weekly_hours, 2, ',', ''), '0'), ',') : null,
                        __('Assunto il') => $employee->hired_on?->format('d/m/Y'),
                        __('Cessato il') => $employee->left_on?->format('d/m/Y'),
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words font-medium">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ __('Squadre') }}</dt>
                        <dd class="mt-1 flex flex-wrap gap-1.5">
                            @forelse ($employee->teams as $team)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $team->color }}" aria-hidden="true"></span>
                                    {{ $team->name }}@if ($team->pivot->is_leader) · {{ __('capo') }}@endif
                                </span>
                            @empty
                                <span class="font-medium">—</span>
                            @endforelse
                        </dd>
                    </div>
                </dl>
            </x-card>
        </aside>
    </div>
</x-app-layout>
