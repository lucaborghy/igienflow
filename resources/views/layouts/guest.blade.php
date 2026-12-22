@php
    // Finché APP_NAME resta quello predefinito di Laravel, si usa il nome del prodotto.
    $brand = config('app.name') === 'Laravel' ? 'igienflow' : config('app.name');
    $pageTitle = isset($title) ? trim(strip_tags((string) $title)) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $pageTitle ? $pageTitle.' · ' : '' }}{{ $brand }}</title>

        <!-- Fonts (Bunny Fonts: nessun dato inviato a Google) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|space-grotesk:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script defer src="https://lucaborghese.it/analytics/a.js" data-endpoint="https://lucaborghese.it/analytics/collect.php"></script>
    </head>
    <body class="bg-canvas font-sans text-night antialiased">
        <x-demo-banner />
        <div class="flex min-h-screen">
            {{-- Pannello del marchio: solo da desktop --}}
            <aside class="relative hidden w-[44%] max-w-xl flex-col justify-between overflow-hidden bg-night p-12 text-white lg:flex">
                <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-accent-500/20 blur-3xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-40 -left-24 h-96 w-96 rounded-full bg-sky-500/10 blur-3xl" aria-hidden="true"></div>

                <a href="/" class="relative flex items-center gap-2.5">
                    <svg class="h-7 w-7 text-accent-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                    <span class="font-display text-xl font-bold tracking-tight">{{ $brand }}</span>
                </a>

                <div class="relative">
                    <p class="font-display text-3xl font-bold leading-tight tracking-tight">
                        {{ __('Il gestionale per le imprese di pulizie.') }}
                    </p>
                    <ul class="mt-8 flex flex-col gap-4 text-sm text-slate-300">
                        @foreach ([
                            __('Il calendario degli interventi si compila dai contratti'),
                            __('Festivi, santo patrono e chiusure già considerati'),
                            __('Squadre e operatori, ognuno con il proprio accesso'),
                        ] as $point)
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent-500/20 text-accent-400">
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="relative text-xs text-slate-500">© {{ now()->year }} {{ $brand }}</p>
            </aside>

            {{-- Contenuto della pagina --}}
            <main class="flex flex-1 flex-col items-center justify-center px-5 py-10 sm:px-8">
                <div class="w-full max-w-md">
                    <a href="/" class="mb-8 flex items-center gap-2.5 lg:hidden">
                        <svg class="h-7 w-7 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c3 4 6 7 6 11a6 6 0 0 1-12 0c0-4 3-7 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                        <span class="font-display text-xl font-bold tracking-tight">{{ $brand }}</span>
                    </a>

                    @isset($title)
                        <h1 class="font-display text-3xl font-bold tracking-tight">{{ $title }}</h1>
                    @endisset
                    @isset($subtitle)
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">{{ $subtitle }}</p>
                    @endisset

                    <div class="mt-8 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200/70 sm:p-8">
                        {{ $slot }}
                    </div>

                    @if (isset($footer) && $footer->isNotEmpty())
                        <div class="mt-6 text-center text-sm text-slate-600">{{ $footer }}</div>
                    @endif
                </div>
            </main>
        </div>
    </body>
</html>
