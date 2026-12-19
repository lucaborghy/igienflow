@php
    $brand = config('app.name') === 'Laravel' ? 'igienflow' : config('app.name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ __('Il tuo modello è pronto') }} · {{ $brand }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|space-grotesk:500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-night antialiased">
        <main class="mx-auto flex min-h-screen max-w-xl flex-col justify-center px-5 py-10 text-center sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-wider text-emerald-700">{{ __('Iscrizione confermata') }}</p>
            <h1 class="mt-3 font-display text-4xl font-bold tracking-tight">{{ __('Ecco il tuo modello') }}</h1>
            <p class="mt-4 text-lg text-slate-600">{{ __('Scaricalo e aprilo con Excel o LibreOffice. Ti ho mandato anche un\'email con il link e tre passi per usarlo.') }}</p>

            <a href="{{ $fileUrl }}" download class="mt-8 inline-flex h-14 w-full items-center justify-center gap-2 rounded-xl bg-accent-500 text-lg font-semibold text-night hover:bg-accent-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-300">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                {{ __('Scarica il modello Excel') }}
            </a>

            @if (Route::has('register'))
            <p class="mt-10 text-sm text-slate-500">
                {{ __('Vuoi che il calendario si compili da solo?') }}
                <a href="{{ route('register') }}?utm_source=pagina-modello" class="font-semibold text-emerald-700 underline hover:text-emerald-800">{{ __('Prova :brand gratis per 30 giorni', ['brand' => $brand]) }}</a>
            </p>
            @endif
        </main>
    </body>
</html>
