@php
    $tenant = Auth::user()->tenant;
    $trialDaysLeft = $tenant?->trialDaysLeft();
@endphp

<header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 sm:px-8 lg:px-10">
    <button type="button" @click="sidebarOpen = true" class="-ms-2 inline-flex h-11 w-11 items-center justify-center rounded-xl text-night-700 hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 lg:hidden" aria-label="{{ __('Apri il menu') }}">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>

    <div class="ms-auto flex items-center gap-4">
        @if ($tenant?->isDemo())
            <span class="inline-flex items-center gap-2 text-sm text-slate-600">
                <span class="h-2 w-2 rounded-full bg-sky-500" aria-hidden="true"></span>
                {{ __('Impresa demo · dati ripristinati ogni notte') }}
            </span>
        @elseif ($tenant?->isReadOnly())
            <span class="inline-flex items-center gap-2 text-sm text-slate-600">
                <span class="h-2 w-2 rounded-full bg-red-500" aria-hidden="true"></span>
                {{ $tenant->scheduled_deletion_at
                    ? __('Sola lettura · dati cancellati il :date', ['date' => $tenant->scheduled_deletion_at->format('d/m/Y')])
                    : __('Sola lettura') }}
            </span>
        @endif
        @if ($trialDaysLeft !== null)
            <span class="inline-flex items-center gap-2 text-sm text-slate-600">
                <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                {{ trans_choice('Prova gratuita · :count giorno rimasto|Prova gratuita · :count giorni rimasti', $trialDaysLeft, ['count' => $trialDaysLeft]) }}
            </span>
        @endif
    </div>
</header>
