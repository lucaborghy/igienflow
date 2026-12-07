{{-- Stato dell'accesso all'app di un dipendente ($employee con user e pendingInvitation caricati). --}}
@if ($employee->user)
    @if ($employee->user->is_active)
        <x-badge variant="success" dot>{{ __('Accesso attivo') }} · {{ $employee->user->role->label() }}</x-badge>
    @else
        <x-badge dot>{{ __('Accesso disattivato') }}</x-badge>
    @endif
@elseif ($employee->pendingInvitation)
    @if ($employee->pendingInvitation->isExpired())
        <x-badge variant="danger" dot>{{ __('Invito scaduto') }}</x-badge>
    @else
        <x-badge variant="warning" dot>{{ __('Invito inviato') }}</x-badge>
    @endif
@else
    <x-badge>{{ __('Nessun accesso') }}</x-badge>
@endif
