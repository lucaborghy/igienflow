@php
    $brand = config('app.name') === 'Laravel' ? 'igienflow' : config('app.name');
    $benefits = [
        __('Inserisci i contratti una volta: il calendario del mese si compila da solo.'),
        __('Ti segnala gli interventi che cadono in un festivo o nel giorno del patrono della sede.'),
        __('Vedi le ore di lavoro di ogni giorno e di ogni contratto.'),
    ];
    // Anteprima del calendario: V = previsto, S = cade in un festivo, da spostare.
    $preview = [
        ['Studio Rossi', ['S', '', '', 'X', '', 'S', '']],
        ['Condominio Aurora', ['', 'X', '', '', 'X', '', '']],
        ['Supermercato Centro', ['X', 'X', '', 'X', 'X', 'X', 'X']],
    ];
    $days = [['V', 1, true], ['S', 2, false], ['D', 3, false], ['L', 4, false], ['M', 5, false], ['M', 6, true], ['G', 7, false]];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('Modello Excel gratuito per imprese di pulizie: il calendario degli interventi con festivi e santo patrono già considerati.') }}">
        <title>{{ __('Modello Excel gratuito: calendario degli interventi di pulizia') }} · {{ $brand }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|space-grotesk:500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-night antialiased">
        <main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-5 py-10 sm:px-8">
            <div class="flex items-center gap-2.5">
                <svg class="h-7 w-7 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                <span class="font-display text-xl font-bold tracking-tight">{{ $brand }}</span>
            </div>

            <div class="mt-10 grid items-center gap-10 lg:grid-cols-[1.1fr_1fr] lg:gap-14">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-emerald-700">{{ __('Modello Excel gratuito') }}</p>
                    <h1 class="mt-3 font-display text-4xl font-bold leading-tight tracking-tight sm:text-5xl">{{ __('Il calendario degli interventi che non dimentica festivi e santo patrono') }}</h1>
                    <p class="mt-5 text-lg leading-relaxed text-slate-600">{{ __('Per imprese di pulizie: inserisci i contratti e vedi subito gli interventi del mese, quelli da spostare e le ore di ogni giorno.') }}</p>
                    <ul class="mt-6 flex flex-col gap-3 text-slate-700">
                        @foreach ($benefits as $benefit)
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-1 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                {{ $benefit }}
                            </li>
                        @endforeach
                    </ul>

                    {{-- Anteprima del calendario --}}
                    <div class="mt-8 hidden overflow-hidden rounded-xl bg-white text-xs shadow-sm ring-1 ring-slate-200 sm:block" aria-hidden="true">
                        <div class="grid grid-cols-[9rem_repeat(7,1fr)] bg-night text-center font-semibold text-white">
                            <div class="px-3 py-1.5 text-left">{{ __('Gennaio') }}</div>
                            @foreach ($days as [$letter, $number, $holiday])
                                <div class="py-1.5 {{ $holiday ? 'bg-red-600' : '' }}">{{ $letter }} {{ $number }}</div>
                            @endforeach
                        </div>
                        @foreach ($preview as [$name, $cells])
                            <div class="grid grid-cols-[9rem_repeat(7,1fr)] border-t border-slate-100 text-center">
                                <div class="truncate px-3 py-1.5 text-left text-slate-600">{{ $name }}</div>
                                @foreach ($cells as $cell)
                                    <div class="py-1.5 font-bold {{ $cell === 'X' ? 'bg-emerald-50 text-emerald-700' : ($cell === 'S' ? 'bg-amber-100 text-amber-800' : '') }}">{{ $cell }}</div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <div id="scarica" class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
                    @if (session('template_status'))
                        <h2 class="font-display text-2xl font-bold tracking-tight">{{ __('Controlla la tua email') }}</h2>
                        <p class="mt-3 rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200" role="status">{{ session('template_status') }}</p>
                        <p class="mt-4 text-sm text-slate-500">{{ __('Non la trovi? Guarda nella cartella spam o promozioni.') }}</p>
                    @else
                        <h2 class="font-display text-2xl font-bold tracking-tight">{{ __('Ricevilo gratis') }}</h2>
                        <p class="mt-2 text-sm text-slate-600">{{ __('Inserisci la tua email: ti mando il link per scaricarlo.') }}</p>

                        <form method="POST" action="{{ route('template.store') }}" class="mt-6 flex flex-col gap-4" novalidate>
                            @csrf
                            <input type="hidden" name="token" value="{{ App\Http\Controllers\WaitlistController::formToken() }}">

                            {{-- Honeypot: invisibile alle persone, i bot lo compilano --}}
                            <div class="absolute -left-[9999px]" aria-hidden="true">
                                <label>{{ __('Non compilare questo campo') }}
                                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                                </label>
                            </div>

                            <div>
                                <label for="template-email" class="sr-only">{{ __('Indirizzo email') }}</label>
                                <x-text-input id="template-email" type="email" name="email" :value="old('email')" required maxlength="254" autocomplete="email" :placeholder="__('La tua email')" class="h-12 w-full" />
                                <x-input-error :messages="$errors->template->get('email')" class="mt-2" />
                            </div>

                            <div>
                                <label for="template-consent" class="inline-flex items-start gap-3">
                                    <input id="template-consent" type="checkbox" name="consent" value="1" @checked(old('consent')) required
                                           class="mt-0.5 h-5 w-5 shrink-0 rounded-md border-slate-300 text-accent-500 shadow-sm focus:ring-accent-500">
                                    <span class="text-sm text-slate-600">{{ __('Voglio ricevere il modello e qualche email con consigli e informazioni sui gestionali per imprese di pulizie. Ho letto l\'') }}<a href="{{ route('privacy') }}" class="font-semibold text-emerald-700 underline hover:text-emerald-800" target="_blank">{{ __('informativa privacy') }}</a>{{ __('. Posso cancellarmi in qualsiasi momento.') }}</span>
                                </label>
                                <x-input-error :messages="$errors->template->get('consent')" class="mt-2" />
                            </div>

                            <button type="submit" class="inline-flex h-14 w-full items-center justify-center rounded-xl bg-accent-500 text-lg font-semibold text-night hover:bg-accent-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300">{{ __('Scarica il modello gratis') }}</button>
                            <p class="text-center text-xs text-slate-500">{{ __('Gratis, senza registrazione al gestionale. Funziona con Excel e LibreOffice.') }}</p>
                        </form>
                    @endif
                </div>
            </div>
        </main>
    </body>
</html>
