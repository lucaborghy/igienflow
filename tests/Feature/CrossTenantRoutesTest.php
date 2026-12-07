<?php

use App\Enums\ContractStatus;
use App\Enums\InterventionStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\EmployeeUnavailability;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

/*
 * Isolamento tra imprese su TUTTE le rotte dell'area riservata (SEC-01, SEC-02, SEC-03).
 * Il test scorre le rotte registrate: una rotta aggiunta in futuro viene controllata da sola.
 * Se la nuova rotta usa un parametro sconosciuto, il test fallisce e chiede di aggiungerlo
 * a companyWithEverything() in tests/Pest.php.
 */

/**
 * @return list<RouteDefinition>
 */
function tenantRoutesWithParameters(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route) => in_array('tenant', $route->gatherMiddleware(), true) && $route->parameterNames() !== [])
        ->values()
        ->all();
}

test('every route answers 404 for another company data', function () {
    $ownerA = User::factory()->owner()->create();
    $dataA = companyWithEverything($ownerA);

    $ownerB = User::factory()->owner()->create();
    companyWithEverything($ownerB);

    $routes = tenantRoutesWithParameters();
    expect($routes)->not->toBeEmpty();

    $failures = [];

    foreach ($routes as $route) {
        $unknown = array_diff($route->parameterNames(), array_keys($dataA));
        expect($unknown)->toBeEmpty('Rotta '.$route->uri().': aggiungi a companyWithEverything() un esempio per '.implode(', ', $unknown));

        $uri = '/'.preg_replace_callback('/\{(\w+)\??\}/', fn (array $match) => $dataA[$match[1]]->getKey(), $route->uri());

        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $status = $this->actingAs($ownerB)->call($method, $uri)->getStatusCode();

            if ($status !== 404) {
                $failures[] = "{$method} {$uri} → {$status}";
            }
        }
    }

    expect($failures)->toBe([]);

    // Nessun dato dell'impresa A è stato modificato o eliminato.
    $ownerA->tenant->execute(function () use ($dataA) {
        expect(Client::count())->toBe(1)
            ->and(Contract::sole()->status)->toBe(ContractStatus::Active)
            ->and(Intervention::find($dataA['intervention']->id)?->status)->toBe(InterventionStatus::Planned)
            ->and(EmployeeUnavailability::count())->toBe(1)
            ->and($dataA['visitRule']->fresh()->is_active)->toBeTrue();
    });
});

test('forms refuse ids of another company', function () {
    $ownerA = User::factory()->owner()->create();
    $dataA = companyWithEverything($ownerA);

    $ownerB = User::factory()->owner()->create();
    $dataB = companyWithEverything($ownerB);

    $this->actingAs($ownerB)
        ->post(route('contracts.store'), ['site_id' => $dataA['site']->id])
        ->assertSessionHasErrors('site_id');

    $this->actingAs($ownerB)
        ->post(route('contracts.visit-rules.store', $dataB['contract']), [
            'default_team_id' => $dataA['team']->id,
            'employees' => [$dataA['employee']->id],
        ])
        ->assertSessionHasErrors(['default_team_id', 'employees.0']);

    $this->actingAs($ownerB)
        ->post(route('contracts.tasks.store', $dataB['contract']), [
            'area_id' => $dataA['area']->id,
            'activity_id' => $dataA['activity']->id,
            'frequency' => 'every_visit',
        ])
        ->assertSessionHasErrors(['area_id', 'activity_id']);

    $this->actingAs($ownerB)
        ->post(route('interventions.store'), [
            'site_id' => $dataA['site']->id,
            'contract_id' => $dataA['contract']->id,
            'team_id' => $dataA['team']->id,
            'employees' => [$dataA['employee']->id],
            'date' => now()->addDay()->toDateString(),
            'start_time' => '09:00',
            'planned_minutes' => 60,
        ])
        ->assertSessionHasErrors(['site_id', 'contract_id', 'team_id', 'employees.0']);

    expect($ownerB->tenant->execute(fn () => [Contract::count(), Intervention::count()]))->toBe([1, 1]);
});
