<?php

use App\Models\User;

/*
 * Matrice ruoli × pagine (SEC-30…SEC-34). Per ogni pagina: [rotta, parametro, titolare, capo squadra, operatore].
 * Una pagina nuova va aggiunta qui con lo stato atteso per ogni ruolo.
 */

dataset('pages', [
    'dashboard' => ['dashboard', null, 200, 200, 200],
    'profilo' => ['profile.edit', null, 200, 200, 200],

    'catalogo attività' => ['activities.index', null, 200, 200, 403],
    'nuova attività' => ['activities.create', null, 200, 403, 403],
    'modifica attività' => ['activities.edit', 'activity', 200, 403, 403],

    'clienti' => ['clients.index', null, 200, 200, 403],
    'nuovo cliente' => ['clients.create', null, 200, 403, 403],
    'scheda cliente' => ['clients.show', 'client', 200, 200, 403],
    'modifica cliente' => ['clients.edit', 'client', 200, 403, 403],
    'modifica referente' => ['contacts.edit', 'contact', 200, 403, 403],
    'nuova sede' => ['clients.sites.create', 'client', 200, 403, 403],
    'scheda sede' => ['sites.show', 'site', 200, 200, 403],
    'modifica sede' => ['sites.edit', 'site', 200, 403, 403],
    'modifica ambiente' => ['areas.edit', 'area', 200, 403, 403],

    'dipendenti' => ['employees.index', null, 200, 200, 403],
    'nuovo dipendente' => ['employees.create', null, 200, 403, 403],
    'scheda dipendente' => ['employees.show', 'employee', 200, 200, 403],
    'modifica dipendente' => ['employees.edit', 'employee', 200, 403, 403],
    'squadre' => ['teams.index', null, 200, 200, 403],
    'nuova squadra' => ['teams.create', null, 200, 403, 403],
    'modifica squadra' => ['teams.edit', 'team', 200, 403, 403],

    'contratti' => ['contracts.index', null, 200, 200, 403],
    'nuovo contratto' => ['contracts.create', null, 200, 403, 403],
    'scheda contratto' => ['contracts.show', 'contract', 200, 200, 403],
    'modifica contratto' => ['contracts.edit', 'contract', 200, 403, 403],
    'nuova regola di visita' => ['contracts.visit-rules.create', 'contract', 200, 403, 403],
    'modifica regola di visita' => ['visit-rules.edit', 'visitRule', 200, 403, 403],
    'modifica attività del contratto' => ['tasks.edit', 'task', 200, 403, 403],

    'calendario' => ['calendar.index', null, 200, 200, 403],
    'nuovo intervento extra' => ['interventions.create', null, 200, 200, 403],
    'scheda intervento' => ['interventions.show', 'intervention', 200, 200, 403],
    'modifica intervento' => ['interventions.edit', 'intervention', 200, 200, 403],
]);

test('each role reaches only its pages', function (string $routeName, ?string $parameter, int $owner, int $teamLeader, int $operator) {
    $ownerUser = User::factory()->owner()->create();
    $data = companyWithEverything($ownerUser);
    $url = route($routeName, $parameter ? $data[$parameter] : []);

    $users = [
        'titolare' => [$ownerUser, $owner],
        'capo squadra' => [User::factory()->for($ownerUser->tenant)->teamLeader()->create(), $teamLeader],
        'operatore' => [User::factory()->for($ownerUser->tenant)->operator()->create(), $operator],
    ];

    foreach ($users as $label => [$user, $expected]) {
        expect($this->actingAs($user)->get($url)->getStatusCode())->toBe($expected, "{$label} su {$url}");
    }
})->with('pages');

test('team leaders see no buttons for actions they cannot do', function () {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);
    $teamLeader = User::factory()->for($owner->tenant)->teamLeader()->create();

    $pages = [
        route('clients.index') => [route('clients.create')],
        route('clients.show', $data['client']) => [route('clients.edit', $data['client']), route('clients.sites.create', $data['client'])],
        route('sites.show', $data['site']) => [route('sites.edit', $data['site'])],
        route('employees.index') => [route('employees.create')],
        route('employees.show', $data['employee']) => [route('employees.edit', $data['employee'])],
        route('teams.index') => [route('teams.create'), route('teams.edit', $data['team'])],
        route('contracts.index') => [route('contracts.create')],
        route('contracts.show', $data['contract']) => [route('contracts.edit', $data['contract']), route('contracts.visit-rules.create', $data['contract'])],
        route('activities.index') => [route('activities.create')],
    ];

    foreach ($pages as $page => $forbiddenLinks) {
        $response = $this->actingAs($teamLeader)->get($page)->assertOk();

        foreach ($forbiddenLinks as $link) {
            $response->assertDontSee('href="'.$link.'"', false);
        }
    }
});

test('the operator menu has no management links', function () {
    $owner = User::factory()->owner()->create();
    $operator = User::factory()->for($owner->tenant)->operator()->create();

    $response = $this->actingAs($operator)->get(route('dashboard'))->assertOk();

    foreach (['clients.index', 'contracts.index', 'employees.index', 'teams.index', 'activities.index', 'calendar.index', 'interventions.create'] as $routeName) {
        $response->assertDontSee('href="'.route($routeName).'"', false);
    }
});
