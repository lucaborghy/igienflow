<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ogni notte rigenera gli interventi delle prossime settimane per tutte le imprese.
Schedule::command('interventions:generate')->dailyAt('02:30')->withoutOverlapping();

// Prove scadute in sola lettura e cancellazione dei dati 30 giorni dopo (progetto dimostrativo).
Schedule::command('tenants:expire-trials')->dailyAt('01:00');
Schedule::command('tenants:purge')->dailyAt('01:15');

// Impresa demo condivisa riportata allo stato iniziale (solo con DEMO_MODE attivo).
Schedule::command('demo:reset')->dailyAt('03:00')->withoutOverlapping()->when(fn () => (bool) config('demo.enabled'));
