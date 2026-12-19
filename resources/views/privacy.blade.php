@php
    $brand = config('app.name') === 'Laravel' ? 'igienflow' : config('app.name');
    $missing = fn (string $what) => '<span class="rounded bg-amber-100 px-1.5 py-0.5 font-semibold text-amber-900">['.e($what).' da completare]</span>';
    $controller = config('demo.privacy_controller') ? e(config('demo.privacy_controller')) : $missing('titolare');
    $email = config('demo.privacy_email')
        ? '<a href="mailto:'.e(config('demo.privacy_email')).'" class="font-semibold text-emerald-700 underline">'.e(config('demo.privacy_email')).'</a>'
        : $missing('email di contatto');
    $hosting = config('demo.privacy_hosting') ? e(config('demo.privacy_hosting')) : $missing('fornitore di hosting');
    $trialDays = App\Tenancy\RegisterTenant::TRIAL_DAYS;
    $retentionDays = config('demo.retention_days');
    $waitlist = config('demo.waitlist.enabled');
    $trialList = config('demo.trial_list.enabled');
    $templateList = config('demo.template_list.enabled');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Informativa privacy') }} · {{ $brand }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|space-grotesk:500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-night antialiased">
        <x-demo-banner />

        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-3xl items-center justify-between px-5 py-5 sm:px-8">
                <a href="/" class="flex items-center gap-2.5">
                    <svg class="h-7 w-7 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                    <span class="font-display text-xl font-bold tracking-tight">{{ $brand }}</span>
                </a>
                <a href="{{ route('login') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">{{ __('Accedi') }}</a>
            </div>
        </header>

        <main class="mx-auto max-w-3xl px-5 py-12 sm:px-8">
            <h1 class="font-display text-3xl font-bold tracking-tight">{{ __('Informativa privacy') }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ __('Ultimo aggiornamento: 19 dicembre 2026') }}</p>

            <div class="mt-8 flex flex-col gap-8 text-[15px] leading-relaxed text-slate-700">
                <section>
                    <h2 class="font-display text-xl font-semibold text-night">1. {{ __('Una versione di prova') }}</h2>
                    <p class="mt-2">{{ __(':brand è una versione di prova, pubblicata come esempio di gestionale sviluppato su misura: puoi provarlo gratis per :days giorni, senza abbonamenti né pagamenti. Ti chiediamo di inserire solo dati di esempio, in particolare per clienti, sedi e dipendenti.', ['brand' => $brand, 'days' => $trialDays]) }}</p>
                </section>

                <section>
                    <h2 class="font-display text-xl font-semibold text-night">2. {{ __('Titolare del trattamento') }}</h2>
                    <p class="mt-2">{!! __('Titolare: :controller. Per qualsiasi richiesta sui tuoi dati scrivi a :email.', ['controller' => $controller, 'email' => $email]) !!}</p>
                </section>

                <section>
                    <h2 class="font-display text-xl font-semibold text-night">3. {{ __('Quali dati trattiamo') }}</h2>
                    <ul class="mt-2 list-disc space-y-1 ps-5">
                        <li>{{ __('Dati della registrazione: ragione sociale e partita IVA dell\'impresa, nome, cognome ed email del titolare, password (conservata solo in forma cifrata).') }}</li>
                        <li>{{ __('Dati inseriti nell\'applicazione: clienti, sedi, dipendenti, squadre, contratti e interventi, compresi gli indirizzi email dei dipendenti invitati.') }}</li>
                        <li>{{ __('Dati tecnici: indirizzo IP e informazioni sulle richieste registrate nei log del server, necessari per la sicurezza.') }}</li>
                        @if ($waitlist)
                            <li>{{ __('Richieste di sviluppo su misura: l\'indirizzo email che inserisci, con data, ora e indirizzo IP della richiesta e la versione del testo di consenso mostrato, come prova del consenso.') }}</li>
                        @endif
                        @if ($templateList)
                            <li>{{ __('Modello Excel gratuito: l\'indirizzo email che inserisci per riceverlo, con data, ora e indirizzo IP della richiesta e la versione del testo di consenso mostrato.') }}</li>
                        @endif
                        @if ($trialList)
                            <li>{{ __('Email sullo sviluppo su misura, se alla registrazione spunti la casella facoltativa: l\'email del titolare, con data, ora e indirizzo IP della richiesta e la versione del testo di consenso mostrato.') }}</li>
                        @endif
                    </ul>
                </section>

                <section>
                    <h2 class="font-display text-xl font-semibold text-night">4. {{ __('Perché e su quale base') }}</h2>
                    <ul class="mt-2 list-disc space-y-1 ps-5">
                        <li>{{ __('Permetterti di usare la prova di :brand che hai richiesto registrandoti (art. 6, par. 1, lett. b del GDPR).', ['brand' => $brand]) }}</li>
                        <li>{{ __('Proteggere il servizio da abusi e accessi non autorizzati (legittimo interesse, art. 6, par. 1, lett. f).') }}</li>
                        @if ($templateList)
                            <li>{{ __('Se chiedi il modello Excel gratuito, inviarti il file e qualche email con consigli e informazioni sui gestionali per imprese di pulizie (consenso, art. 6, par. 1, lett. a). Puoi revocarlo in qualsiasi momento con il link presente in ogni email.') }}</li>
                        @endif
                        @if ($trialList)
                            <li>{{ __('Se alla registrazione scegli di riceverle, inviarti via email idee ed esempi sullo sviluppo di gestionali su misura e la proposta di un primo confronto gratuito (consenso, art. 6, par. 1, lett. a). Il consenso è facoltativo, non condiziona la prova e puoi revocarlo in qualsiasi momento con il link presente in ogni email.') }}</li>
                        @endif
                        @if ($waitlist)
                            <li>{{ __('Se chiedi di essere ricontattato per uno sviluppo su misura, ricontattarti via email e inviarti informazioni su questo servizio (consenso, art. 6, par. 1, lett. a). Puoi revocarlo in qualsiasi momento con il link presente in ogni email.') }}</li>
                        @endif
                    </ul>
                    <p class="mt-2">{{ ($waitlist || $trialList || $templateList) ? __('Oltre alle comunicazioni via email a cui ti iscrivi, non usiamo i dati per marketing o profilazione e non li cediamo a terzi.') : __('Non usiamo i dati per marketing o profilazione e non li cediamo a terzi.') }}</p>
                </section>

                <section>
                    <h2 class="font-display text-xl font-semibold text-night">5. {{ __('Per quanto tempo') }}</h2>
                    <p class="mt-2">{{ __('La prova dura :days giorni. Alla scadenza l\'impresa passa in sola lettura per altri :retention giorni, poi impresa, utenti e tutti i dati inseriti vengono cancellati automaticamente. Puoi chiedere la cancellazione anticipata in qualsiasi momento. Gli accessi demo condivisi vengono riportati allo stato iniziale ogni notte. I log tecnici sono conservati per il tempo necessario alla sicurezza.', ['days' => $trialDays, 'retention' => $retentionDays]) }}
                        @if ($waitlist || $trialList || $templateList)
                            {{ __('I dati delle liste email restano finché non ti cancelli o revochi il consenso.') }}
                        @endif
                    </p>
                </section>

                <section>
                    <h2 class="font-display text-xl font-semibold text-night">6. {{ __('Chi tratta i dati per nostro conto') }}</h2>
                    <p class="mt-2">{!! __('Il fornitore di hosting (:hosting) e il servizio di invio delle email, che agiscono come responsabili del trattamento. I caratteri tipografici sono serviti da Bunny Fonts, senza cookie né tracciamento.', ['hosting' => $hosting]) !!}
                        @if ($waitlist || $trialList || $templateList)
                            {{ __('Gli iscritti alle liste email sono gestiti con Brevo (Sendinblue SAS, Francia), anch\'esso responsabile del trattamento.') }}
                        @endif
                    </p>
                </section>

                <section>
                    <h2 class="font-display text-xl font-semibold text-night">7. {{ __('Cookie') }}</h2>
                    <p class="mt-2">{{ __('Usiamo solo cookie tecnici indispensabili: quello di sessione, per mantenerti collegato, e quello di protezione dei moduli (CSRF). Non ci sono cookie di profilazione né di terze parti, quindi non serve un banner di consenso.') }}</p>
                </section>

                <section>
                    <h2 class="font-display text-xl font-semibold text-night">8. {{ __('I tuoi diritti') }}</h2>
                    <p class="mt-2">{!! __('Puoi chiedere accesso, rettifica, cancellazione, limitazione e portabilità dei tuoi dati e opporti al trattamento scrivendo a :email. Puoi anche presentare reclamo al Garante per la protezione dei dati personali (garanteprivacy.it).', ['email' => $email]) !!}</p>
                </section>
            </div>
        </main>
    </body>
</html>
