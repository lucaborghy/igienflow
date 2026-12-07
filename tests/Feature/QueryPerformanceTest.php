<?php

use App\Models\Client;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Site;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/*
 * Performance strutturali (PERF-01, PERF-02): nessuna relazione caricata riga per riga (N+1)
 * e un numero di query per pagina che non cresce con il numero di sedi e di interventi.
 * I tempi reali (PERF-03 e seguenti) restano test manuali.
 */

const QUERY_LIMIT_PER_PAGE = 60;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-31 08:00'));
});

afterEach(function () {
    Model::preventLazyLoading(false);
});

/**
 * Aggiunge sedi servite con un contratto attivo, tre visite a settimana e gli interventi generati.
 */
function addServedSites(User $owner, Team $team, Employee $employee, int $count): void
{
    $owner->tenant->execute(function () use ($team, $employee, $count) {
        foreach (range(1, $count) as $i) {
            $site = Site::factory()->for(Client::factory())->create(['patron_day' => null]);
            $contract = Contract::factory()->for($site)->active()->create(['starts_on' => now()->startOfYear(), 'holiday_policy' => 'work']);
            $rule = $contract->visitRules()->make([
                'rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=MO,WE,FR',
                'starts_on' => now()->startOfYear(),
                'start_time' => sprintf('%02d:00', 6 + $i % 12),
                'duration_minutes' => 90,
                'is_active' => true,
            ]);
            $rule->forceFill(['default_team_id' => $team->id])->save();
            $rule->syncEmployees([$employee->id]);
            $contract->regenerateInterventions();
        }
    });
}

/**
 * @param  array<string, Model>  $data
 * @return array<string, string>
 */
function heavyPages(array $data): array
{
    return [
        'dashboard' => route('dashboard'),
        'calendario per squadra' => route('calendar.index'),
        'calendario per operatore' => route('calendar.index', ['vista' => 'operatori']),
        'calendario per sede' => route('calendar.index', ['vista' => 'sedi']),
        'clienti' => route('clients.index'),
        'contratti' => route('contracts.index'),
        'dipendenti' => route('employees.index'),
        'squadre' => route('teams.index'),
        'scheda contratto' => route('contracts.show', $data['contract']),
        'scheda sede' => route('sites.show', $data['site']),
        'scheda dipendente' => route('employees.show', $data['employee']),
        'scheda intervento' => route('interventions.show', $data['intervention']),
    ];
}

/**
 * @param  array<string, string>  $pages
 * @return array<string, int>
 */
function queriesPerPage(User $user, array $pages): array
{
    DB::enableQueryLog();
    $counts = [];

    foreach ($pages as $label => $url) {
        DB::flushQueryLog();
        test()->actingAs($user)->get($url)->assertOk();
        $counts[$label] = count(DB::getQueryLog());
    }

    DB::disableQueryLog();

    return $counts;
}

test('the main pages load without lazy loading', function () {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);
    $extraEmployee = $owner->tenant->execute(fn () => Employee::factory()->create());
    addServedSites($owner, $data['team'], $extraEmployee, 4);

    $operator = User::factory()->for($owner->tenant)->operator()->create();
    $owner->tenant->execute(fn () => $data['employee']->forceFill(['user_id' => $operator->id])->save());

    // Attivo solo per le pagine, non per la preparazione dei dati.
    // Senza gestione delle eccezioni l'errore indica modello e relazione caricati riga per riga.
    Model::preventLazyLoading();
    $this->withoutExceptionHandling();

    foreach (heavyPages($data) as $url) {
        $this->actingAs($owner)->get($url)->assertOk();
    }

    $this->actingAs($operator)->get(route('dashboard'))->assertOk();
});

test('the number of queries does not grow with the data', function () {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);
    $extraEmployee = $owner->tenant->execute(fn () => Employee::factory()->create());

    addServedSites($owner, $data['team'], $extraEmployee, 2);
    $before = queriesPerPage($owner, heavyPages($data));

    addServedSites($owner, $data['team'], $extraEmployee, 10);
    $after = queriesPerPage($owner, heavyPages($data));

    foreach ($after as $page => $count) {
        expect($count)
            ->toBeLessThanOrEqual($before[$page] + 2, "{$page}: {$before[$page]} query con 3 sedi, {$count} con 13")
            ->toBeLessThanOrEqual(QUERY_LIMIT_PER_PAGE, "{$page}: {$count} query");
    }
});
