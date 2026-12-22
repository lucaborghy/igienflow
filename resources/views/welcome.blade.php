@php
    // Finché APP_NAME resta quello predefinito di Laravel, la pagina usa il nome del prodotto.
    $brand = config('app.name') === 'Laravel' ? 'igienflow' : config('app.name');
    $trialDays = App\Tenancy\RegisterTenant::TRIAL_DAYS;

    $features = [
        ['title' => 'Contratti chiari', 'text' => 'Canone fisso, a ore, a visita o misto. Numerazione automatica, stato del contratto e attività da svolgere ambiente per ambiente.', 'icon' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>'],
        ['title' => 'Il calendario si compila da solo', 'text' => 'Imposti una volta quando si va (ogni martedì, a settimane alterne, l\'ultimo giorno del mese) e gli interventi delle prossime settimane sono già pronti.', 'icon' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h2M14 14h2M8 18h2"/>'],
        ['title' => 'Festivi e santo patrono', 'text' => 'Festività nazionali, Pasqua e Pasquetta, il patrono di ogni sede e i periodi di chiusura. Per ogni contratto scegli se saltare, anticipare, posticipare o lavorare comunque.', 'icon' => '<path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/><circle cx="12" cy="12" r="3"/>'],
        ['title' => 'Squadre e operatori', 'text' => 'Organizza le squadre con il loro capo, registra ferie e permessi, invita i dipendenti via email: ognuno entra con il proprio account e il proprio ruolo.', 'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 4.8"/>'],
        ['title' => 'Imprevisti sotto controllo', 'text' => 'Sposti, riassegni o annulli una visita in pochi clic, aggiungi interventi extra. Il calendario ti avvisa se un operatore è assente o è già impegnato altrove.', 'icon' => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>'],
        ['title' => 'Clienti, sedi e ambienti', 'text' => 'Referenti, indirizzi, note di accesso e ambienti di ogni sede: chi va sul posto sa dove andare e cosa fare.', 'icon' => '<path d="M3 21h18M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6M9 10h.01M15 10h.01"/>'],
    ];

    $steps = [
        ['title' => 'Inserisci clienti e sedi', 'text' => 'Anagrafiche, referenti e ambienti da pulire. Il catalogo delle attività è già pronto e lo adatti al tuo modo di lavorare.'],
        ['title' => 'Crea il contratto', 'text' => 'Condizioni economiche, giorni e orari delle visite, squadra incaricata e attività con la loro frequenza.'],
        ['title' => 'Gestisci solo le eccezioni', 'text' => 'Il calendario si aggiorna da solo, festivi compresi. Tu intervieni quando qualcosa cambia.'],
    ];

    // Settimana d'esempio per l'anteprima del calendario nella parte alta.
    $preview = [
        ['team' => 'Squadra Nord', 'color' => '#10B981', 'cells' => [0 => ['18:30', 'Studio Ferri'], 2 => ['18:30', 'Studio Ferri'], 4 => ['07:00', 'Palestra Fit']]],
        ['team' => 'Squadra Centro', 'color' => '#3B82F6', 'cells' => [1 => ['06:00', 'Condominio Aurora'], 3 => ['13:00', 'Uffici Delta', 'warn'], 4 => ['06:00', 'Condominio Aurora']]],
        ['team' => 'Squadra Sud', 'color' => '#F59E0B', 'cells' => [0 => ['08:00', 'Scuola Rodari'], 2 => ['08:00', 'Scuola Rodari'], 3 => ['20:00', 'Negozio Blu', 'extra']]],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ $brand }}: il gestionale per imprese di pulizie. Contratti, calendario degli interventi, squadre e festività in un unico posto.">

        <title>{{ $brand }} · Il gestionale per imprese di pulizie</title>

        <!-- Fonts (Bunny Fonts: nessun dato inviato a Google) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|space-grotesk:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script defer src="https://lucaborghese.it/analytics/a.js" data-endpoint="https://lucaborghese.it/analytics/collect.php"></script>
    </head>
    <body class="bg-canvas font-sans text-night antialiased">
        <x-demo-banner />
        <a href="#contenuto" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold">{{ __('Vai al contenuto') }}</a>

        {{-- Parte alta scura: navigazione e presentazione --}}
        <div class="relative overflow-hidden bg-night text-white">
            <div class="pointer-events-none absolute -right-40 -top-40 h-[32rem] w-[32rem] rounded-full bg-accent-500/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-48 -left-32 h-[28rem] w-[28rem] rounded-full bg-sky-500/10 blur-3xl" aria-hidden="true"></div>

            <header class="relative mx-auto flex max-w-6xl items-center justify-between gap-6 px-5 py-6 sm:px-8">
                <a href="/" class="flex items-center gap-2.5">
                    <svg class="h-7 w-7 text-accent-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                    <span class="font-display text-xl font-bold tracking-tight">{{ $brand }}</span>
                </a>

                <nav aria-label="{{ __('Sezioni') }}" class="hidden items-center gap-8 text-sm font-medium text-slate-300 md:flex">
                    <a href="#funzioni" class="hover:text-white">{{ __('Funzioni') }}</a>
                    <a href="#come-funziona" class="hover:text-white">{{ __('Come funziona') }}</a>
                    @if (config('demo.enabled'))
                        <a href="#progetto" class="hover:text-white">{{ __('Prova la demo') }}</a>
                    @else
                        <a href="#prezzi" class="hover:text-white">{{ __('Prezzi') }}</a>
                    @endif
                </nav>

                @if (Route::has('login'))
                    <div class="flex items-center gap-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex h-11 items-center rounded-xl bg-accent-500 px-5 text-sm font-semibold text-night hover:bg-accent-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300">{{ __('Vai alla dashboard') }}</a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-200 hover:bg-white/10 hover:text-white">{{ __('Accedi') }}</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="hidden h-11 items-center rounded-xl bg-accent-500 px-5 text-sm font-semibold text-night hover:bg-accent-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300 sm:inline-flex">{{ __('Prova gratis') }}</a>
                            @endif
                        @endauth
                    </div>
                @endif
            </header>

            <section id="contenuto" class="relative mx-auto grid max-w-6xl items-center gap-14 px-5 pb-20 pt-10 sm:px-8 lg:grid-cols-[1fr_1.1fr] lg:pb-28 lg:pt-16">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-accent-300 ring-1 ring-white/15">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent-400" aria-hidden="true"></span>
                        {{ __('Per imprese di pulizie da 10 a 50 operatori') }}
                    </p>
                    <h1 class="mt-6 font-display text-4xl font-bold leading-[1.1] tracking-tight sm:text-5xl">
                        {{ __('Contratti, squadre e interventi.') }}
                        <span class="text-accent-400">{{ __('Finalmente in ordine.') }}</span>
                    </h1>
                    <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-300">
                        {{ __(':brand trasforma i tuoi contratti in un calendario sempre aggiornato: sai chi va, dove, quando e cosa deve fare. Senza fogli Excel e senza telefonate per ricordarlo.', ['brand' => $brand]) }}
                    </p>
                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-flex h-12 items-center gap-2 rounded-xl bg-accent-500 px-6 text-base font-semibold text-night shadow-lg shadow-accent-500/20 hover:bg-accent-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300">
                                {{ __('Prova gratis per :days giorni', ['days' => $trialDays]) }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        @endif
                        <a href="#come-funziona" class="inline-flex h-12 items-center rounded-xl px-5 text-base font-semibold text-slate-200 ring-1 ring-white/20 hover:bg-white/10 hover:text-white">{{ __('Scopri come funziona') }}</a>
                    </div>
                    <p class="mt-5 text-sm text-slate-400">{{ __('Tutte le funzioni incluse durante la prova.') }}</p>
                </div>

                {{-- Anteprima del calendario (dati d'esempio) --}}
                <figure class="rounded-2xl bg-white p-4 text-night shadow-2xl shadow-black/40 ring-1 ring-white/10 sm:p-5">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-base font-semibold">{{ __('Settimana 7 – 13 giugno') }}</span>
                        <span class="rounded-full bg-accent-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">{{ __('9 interventi') }}</span>
                    </div>
                    <div class="mt-4 overflow-hidden rounded-xl ring-1 ring-slate-200">
                        <div class="grid grid-cols-[5.5rem_repeat(5,1fr)] bg-slate-50 text-[11px] font-medium text-slate-500">
                            <span class="px-2 py-2"></span>
                            @foreach (['Lun 7', 'Mar 8', 'Mer 9', 'Gio 10', 'Ven 11'] as $day)
                                <span class="border-l border-slate-200 px-2 py-2">{{ $day }}</span>
                            @endforeach
                        </div>
                        @foreach ($preview as $row)
                            <div class="grid grid-cols-[5.5rem_repeat(5,1fr)] border-t border-slate-100 text-[11px]">
                                <span class="flex items-start gap-1.5 px-2 py-2 font-semibold leading-tight">
                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $row['color'] }}" aria-hidden="true"></span>
                                    {{ $row['team'] }}
                                </span>
                                @foreach (range(0, 4) as $i)
                                    <span class="min-h-[3.75rem] border-l border-slate-100 p-1">
                                        @isset($row['cells'][$i])
                                            @php([$time, $site, $flag] = $row['cells'][$i] + [2 => null])
                                            <span class="block rounded-md px-1.5 py-1 ring-1 {{ $flag === 'warn' ? 'bg-red-50 ring-red-300' : 'bg-white ring-slate-200' }}">
                                                <span class="block font-semibold">{{ $time }} @if ($flag === 'extra')<span class="font-normal text-sky-700">· extra</span>@endif</span>
                                                <span class="block truncate text-slate-600">{{ $site }}</span>
                                                @if ($flag === 'warn')
                                                    <span class="block font-semibold text-red-700">{{ __('1 conflitto') }}</span>
                                                @endif
                                            </span>
                                        @endisset
                                    </span>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    <figcaption class="mt-3 text-xs text-slate-500">{{ __('Il calendario per squadra, con gli interventi extra e i conflitti in evidenza.') }}</figcaption>
                </figure>
            </section>
        </div>

        <main>
            {{-- Funzioni --}}
            <section id="funzioni" aria-labelledby="funzioni-title" class="mx-auto max-w-6xl scroll-mt-8 px-5 py-20 sm:px-8 lg:py-28">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-wider text-emerald-700">{{ __('Funzioni') }}</p>
                    <h2 id="funzioni-title" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Pensato per come lavora davvero un\'impresa di pulizie') }}</h2>
                    <p class="mt-4 text-lg text-slate-600">{{ __('Visite ricorrenti, sedi diverse, squadre che cambiano, festivi e imprevisti: tutto quello che oggi tieni a mente o su un foglio.') }}</p>
                </div>

                <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($features as $feature)
                        <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200/70">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-night text-accent-400">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $feature['icon'] !!}</svg>
                            </span>
                            <h3 class="mt-5 font-display text-lg font-semibold">{{ $feature['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $feature['text'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- Come funziona --}}
            <section id="come-funziona" aria-labelledby="come-title" class="scroll-mt-8 border-y border-slate-200 bg-white">
                <div class="mx-auto max-w-6xl px-5 py-20 sm:px-8 lg:py-28">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold uppercase tracking-wider text-emerald-700">{{ __('Come funziona') }}</p>
                        <h2 id="come-title" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Operativo in un pomeriggio') }}</h2>
                    </div>

                    <ol class="mt-14 grid gap-10 md:grid-cols-3">
                        @foreach ($steps as $index => $step)
                            <li class="relative">
                                <span class="font-display text-5xl font-bold text-accent-500/30" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <h3 class="mt-3 font-display text-xl font-semibold">{{ $step['title'] }}</h3>
                                <p class="mt-2 leading-relaxed text-slate-600">{{ $step['text'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            @if (config('demo.enabled'))
                {{-- Prova della demo: al posto dei prezzi --}}
                <section id="progetto" aria-labelledby="progetto-title" class="mx-auto max-w-6xl scroll-mt-8 px-5 py-20 sm:px-8 lg:py-28">
                    <div class="grid items-center gap-10 rounded-3xl bg-night p-8 text-white sm:p-12 lg:grid-cols-[1.3fr_1fr]">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wider text-accent-300">{{ __('Prova la demo') }}</p>
                            <h2 id="progetto-title" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Provalo dal vivo, gratis e senza impegno') }}</h2>
                            <p class="mt-4 text-lg leading-relaxed text-slate-300">{{ __('Entra con un accesso demo oppure registra un\'impresa di prova e usa :brand per :days giorni con dati di esempio. Non ti chiediamo dati di pagamento.', ['brand' => $brand, 'days' => $trialDays]) }}</p>
                            <p class="mt-3 text-sm leading-relaxed text-slate-400">{{ __('Alla fine della prova l\'account resta consultabile in sola lettura per altri :retention giorni, poi i dati vengono cancellati.', ['retention' => config('demo.retention_days')]) }}</p>
                            <h3 class="mt-8 font-display text-lg font-semibold">{{ __('Chi c\'è dietro :brand', ['brand' => $brand]) }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-300">{{ __(':brand è progettato e sviluppato da Luca Borghese, web developer freelance da 10 anni, che realizza gestionali su misura per le imprese.', ['brand' => $brand]) }} <a href="https://lucaborghese.it" class="font-semibold text-accent-300 hover:text-white" rel="noopener" target="_blank">lucaborghese.it</a></p>
                            @if (config('demo.waitlist.enabled'))
                                <p class="mt-3 text-sm leading-relaxed text-slate-300">{{ __('Ti serve qualcosa di diverso?') }} <a href="#su-misura" class="font-semibold text-accent-300 hover:text-white">{{ __('Più sotto puoi chiedermi un gestionale su misura.') }}</a></p>
                            @endif
                        </div>
                        <div class="flex flex-col gap-3 rounded-2xl bg-white/5 p-6 ring-1 ring-white/15">
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-accent-500 text-base font-semibold text-night hover:bg-accent-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300">{{ __('Prova gratis per :days giorni', ['days' => $trialDays]) }}</a>
                            @endif
                            <a href="{{ route('login') }}" class="inline-flex h-12 w-full items-center justify-center rounded-xl text-base font-semibold text-white ring-1 ring-white/25 hover:bg-white/10">{{ __('Entra con un accesso demo') }}</a>
                            @if (config('demo.repository_url') || config('demo.case_study_url'))
                                <div class="mt-2 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm font-semibold text-accent-300">
                                    @if (config('demo.repository_url'))
                                        <a href="{{ config('demo.repository_url') }}" class="hover:text-white" rel="noopener" target="_blank">{{ __('Codice su GitHub') }}</a>
                                    @endif
                                    @if (config('demo.case_study_url'))
                                        <a href="{{ config('demo.case_study_url') }}" class="hover:text-white" rel="noopener" target="_blank">{{ __('Leggi il caso studio') }}</a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @else
            {{-- Prezzi --}}
            <section id="prezzi" aria-labelledby="prezzi-title" class="mx-auto max-w-6xl scroll-mt-8 px-5 py-20 sm:px-8 lg:py-28">
                <div class="grid items-center gap-10 rounded-3xl bg-night p-8 text-white sm:p-12 lg:grid-cols-[1.3fr_1fr]">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wider text-accent-300">{{ __('Prezzi') }}</p>
                        <h2 id="prezzi-title" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Paghi per le sedi che servi, non per le persone') }}</h2>
                        <p class="mt-4 text-lg leading-relaxed text-slate-300">{{ __('Il canone dipende solo dalle sedi attive. Aggiungi dipendenti, squadre e capi squadra senza costi in più.') }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/5 p-6 ring-1 ring-white/15">
                        <ul class="flex flex-col gap-3 text-sm text-slate-200">
                            @foreach ([__('Prova gratuita di :days giorni', ['days' => $trialDays]), __('Utenti e dipendenti illimitati'), __('Tutte le funzioni incluse'), __('Dati separati e riservati per ogni impresa')] as $point)
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-accent-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="mt-6 inline-flex h-12 w-full items-center justify-center rounded-xl bg-accent-500 text-base font-semibold text-night hover:bg-accent-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300">{{ __('Inizia la prova gratuita') }}</a>
                        @endif
                    </div>
                </div>
            </section>
            @endif

            @if (config('demo.waitlist.enabled'))
                {{-- Richieste di sviluppo su misura (lista Brevo, doppio opt-in) --}}
                <section id="su-misura" aria-labelledby="su-misura-title" class="relative scroll-mt-8 overflow-hidden border-t border-slate-200 bg-white">
                    <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 py-20 sm:px-8 lg:grid-cols-[1.2fr_1fr] lg:py-28">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wider text-emerald-700">{{ __('Sviluppo su misura') }}</p>
                            <h2 id="su-misura-title" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Ti serve un gestionale costruito sulla tua impresa?') }}</h2>
                            <p class="mt-4 text-lg leading-relaxed text-slate-600">{{ __('Partendo da :brand posso sviluppare un gestionale con le funzioni, i flussi di lavoro e i documenti che usi davvero. Lascia la tua email e ti ricontatto per capire di cosa hai bisogno.', ['brand' => $brand]) }}</p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-200">
                            <ul class="flex flex-col gap-3 text-sm text-slate-700">
                                @foreach ([__('Primo confronto gratuito e senza impegno, anche in videochiamata'), __('Funzioni su misura: contratti, turni, consuntivi, report o app per gli operatori'), __('Si parte da una base già funzionante, non da zero'), __('Sviluppo, hosting e assistenza con un unico referente')] as $benefit)
                                    <li class="flex items-start gap-2.5">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                        {{ $benefit }}
                                    </li>
                                @endforeach
                            </ul>

                            @if (session('waitlist_status'))
                                <p class="mt-6 rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200" role="status">{{ session('waitlist_status') }}</p>
                            @else
                                <form method="POST" action="{{ route('waitlist.store') }}" class="mt-6 flex flex-col gap-3" novalidate>
                                    @csrf
                                    <input type="hidden" name="token" value="{{ App\Http\Controllers\WaitlistController::formToken() }}">

                                    {{-- Honeypot: invisibile alle persone, i bot lo compilano --}}
                                    <div class="absolute -left-[9999px]" aria-hidden="true">
                                        <label>{{ __('Non compilare questo campo') }}
                                            <input type="text" name="website" tabindex="-1" autocomplete="off">
                                        </label>
                                    </div>

                                    <div>
                                        <label for="waitlist-email" class="sr-only">{{ __('Indirizzo email') }}</label>
                                        <x-text-input id="waitlist-email" type="email" name="email" :value="old('email')" required maxlength="254" autocomplete="email" :placeholder="__('La tua email')" class="h-12 w-full" />
                                        <x-input-error :messages="$errors->waitlist->get('email')" class="mt-2" />
                                    </div>

                                    <div>
                                        <label for="waitlist-consent" class="inline-flex items-start gap-3">
                                            <input id="waitlist-consent" type="checkbox" name="consent" value="1" @checked(old('consent')) required
                                                   class="mt-0.5 h-5 w-5 shrink-0 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                                            <span class="text-sm text-slate-600">{{ __('Voglio essere ricontattato via email per parlare di uno sviluppo su misura e ricevere informazioni su questo servizio. Ho letto l\'') }}<a href="{{ route('privacy') }}" class="font-semibold text-emerald-700 underline hover:text-emerald-800" target="_blank">{{ __('informativa privacy') }}</a>{{ __('. Posso cancellarmi in qualsiasi momento.') }}</span>
                                        </label>
                                        <x-input-error :messages="$errors->waitlist->get('consent')" class="mt-2" />
                                    </div>

                                    <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-night text-base font-semibold text-white hover:bg-night-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300">{{ __('Voglio essere ricontattato') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            @endif
        </main>

        <footer class="border-t border-slate-200">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-slate-500 sm:px-8">
                <span>© {{ now()->year }} {{ $brand }}</span>
                <nav aria-label="{{ __('Collegamenti') }}" class="flex gap-6">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="hover:text-night">{{ __('Accedi') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="hover:text-night">{{ __('Prova gratis') }}</a>
                    @endif
                    <a href="{{ route('privacy') }}" class="hover:text-night">{{ __('Privacy') }}</a>
                </nav>
            </div>
        </footer>
    </body>
</html>
