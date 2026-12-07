{{-- Messaggi di sessione: 'success' (esito positivo) e 'warning' (avviso).
     'status' resta riservato ai messaggi interni di Breeze (es. 'profile-updated'). --}}
@if (session('success'))
    <div role="status" class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
        <x-icon name="check" class="h-5 w-5 shrink-0" />
        {{ session('success') }}
    </div>
@endif

@if (session('warning'))
    <div role="alert" class="mb-6 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
        <x-icon name="alert" class="h-5 w-5 shrink-0" />
        {{ session('warning') }}
    </div>
@endif
