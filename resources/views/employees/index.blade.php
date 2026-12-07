@php
    $tabs = ['attivi' => __('Attivi'), 'non-attivi' => __('Non più attivi')];
@endphp

<x-app-layout>
    <x-page-header :title="__('Dipendenti')" :description="__('Le persone che pianifichi negli interventi. Puoi invitarle ad accedere all\'app.')">
        @can('create', App\Models\Employee::class)
            <x-slot name="actions">
                <a href="{{ route('employees.create') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-accent-400 px-5 text-sm font-semibold text-night transition hover:bg-accent-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 focus-visible:ring-offset-2">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Nuovo dipendente') }}
                </a>
            </x-slot>
        @endcan
    </x-page-header>

    <nav aria-label="{{ __('Filtra per stato') }}" class="mb-4 flex gap-6 border-b border-slate-200">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('employees.index', $key === 'attivi' ? [] : ['stato' => $key]) }}"
               @if ($status === $key) aria-current="page" @endif
               class="-mb-px border-b-2 pb-3 text-sm {{ $status === $key ? 'border-night font-semibold text-night' : 'border-transparent font-medium text-slate-500 hover:text-night' }}">
                {{ $label }} <span class="font-medium {{ $status === $key ? 'text-slate-500' : '' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] border-separate border-spacing-y-2 text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500">
                    <th class="px-5 font-medium">{{ __('Dipendente') }}</th>
                    <th class="px-5 font-medium">{{ __('Squadre') }}</th>
                    <th class="px-5 font-medium">{{ __('Ore settimanali') }}</th>
                    <th class="px-5 font-medium">{{ __('Accesso all\'app') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $employee)
                    <tr class="bg-white">
                        <td class="rounded-l-[10px] px-5 py-3.5">
                            <a href="{{ route('employees.show', $employee) }}" class="font-semibold text-night hover:text-emerald-700 hover:underline">{{ $employee->fullName() }}</a>
                            @if ($employee->email)
                                <div class="mt-0.5 text-slate-500">{{ $employee->email }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($employee->teams as $team)
                                    <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $team->color }}" aria-hidden="true"></span>
                                        {{ $team->name }}@if ($team->pivot->is_leader) · {{ __('capo') }}@endif
                                    </span>
                                @empty
                                    <span class="text-slate-400">—</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $employee->weekly_hours !== null ? rtrim(rtrim(number_format((float) $employee->weekly_hours, 2, ',', ''), '0'), ',') : '—' }}</td>
                        <td class="rounded-r-[10px] px-5 py-3.5">
                            @include('employees.partials.access-badge')
                        </td>
                    </tr>
                @empty
                    <tr class="bg-white">
                        <td colspan="4" class="rounded-[10px] px-5 py-10 text-center text-slate-500">
                            {{ $status === 'attivi' ? __('Non hai ancora dipendenti. Aggiungi il primo.') : __('Nessun dipendente non più attivo.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
