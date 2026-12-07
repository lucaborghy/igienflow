<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ogni notte rigenera gli interventi delle prossime settimane per tutte le imprese.
Schedule::command('interventions:generate')->dailyAt('02:30')->withoutOverlapping();
