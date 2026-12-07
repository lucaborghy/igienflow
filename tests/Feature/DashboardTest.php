<?php

use App\Enums\InterventionStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Intervention;
use App\Models\Site;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Contratto attivo con visita ogni mercoledì alle 18:30, generato lunedì 31 maggio 2027.
 * Poi "oggi" diventa mercoledì 2 giugno alle 8:00.
 *
 * @return array{owner: User, site: Site, member: Employee}
 */
function dashboardSetup(): array
{
    test()->travelTo(CarbonImmutable::parse('2027-05-31 09:00'));
    $owner = User::factory()->owner()->create();

    $data = $owner->tenant->execute(function () {
        $site = Site::factory()->for(Client::factory())->create(['patron_day' => null]);
        $member = Employee::factory()->create();
        $team = Team::factory()->create();
        $team->syncMembers([$member->id], null);

        $contract = Contract::factory()->for($site)->active()->create(['starts_on' => '2027-01-01', 'holiday_policy' => 'work']);
        $rule = $contract->visitRules()->make([
            'rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=WE', 'starts_on' => '2027-01-01', 'start_time' => '18:30', 'duration_minutes' => 120, 'is_active' => true,
        ]);
        $rule->forceFill(['default_team_id' => $team->id])->save();
        $contract->regenerateInterventions();

        return ['site' => $site, 'member' => $member];
    });

    test()->travelTo(CarbonImmutable::parse('2027-06-02 08:00'));

    return ['owner' => $owner, ...$data];
}

test('each role gets its own dashboard', function (string $state, array $visible, array $hidden) {
    $user = User::factory()->{$state}()->create();

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

    foreach ($visible as $text) {
        $response->assertSee($text);
    }
    foreach ($hidden as $text) {
        $response->assertDontSee($text);
    }
})->with([
    'owner' => ['owner', ['Primi passi', 'Da sistemare', 'Contratti in scadenza'], []],
    'team leader' => ['teamLeader', ['Da sistemare', 'Contratti in scadenza'], ['Primi passi']],
    'operator' => ['operator', ['I tuoi prossimi interventi', 'Qui troverai gli interventi'], ['Da sistemare', 'Primi passi', 'Intervento extra']],
]);

test('the planner dashboard shows today, things to fix and absences', function () {
    ['owner' => $owner, 'site' => $site, 'member' => $member] = dashboardSetup();

    $owner->tenant->execute(function () use ($member) {
        $member->unavailabilities()->create(['starts_at' => '2027-06-02 00:00:00', 'ends_at' => '2027-06-02 23:59:59', 'reason' => 'vacation']);

        Intervention::whereDate('planned_start', '2027-06-09')->first()
            ->forceFill(['team_id' => null, 'status' => InterventionStatus::NeedsReview])->save();
    });

    $this->actingAs($owner)->get(route('dashboard'))
        ->assertOk()
        ->assertSee($site->name)
        ->assertSee('18:30–20:30')
        ->assertSee('Conflitto')
        ->assertSee($member->fullName().' è assente')
        ->assertSee('Nessuna squadra o operatore assegnato.')
        ->assertSee('Assenze dei prossimi 7 giorni');
});

test('contracts expiring without renewal are listed', function () {
    $owner = User::factory()->owner()->create();
    $contract = $owner->tenant->execute(fn () => Contract::factory()
        ->for(Site::factory()->for(Client::factory()))
        ->active()
        ->create(['starts_on' => now()->subYear(), 'ends_on' => now()->addDays(30), 'auto_renew' => false]));

    $this->actingAs($owner)->get(route('dashboard'))
        ->assertOk()
        ->assertSee($contract->number)
        ->assertSee('scade il '.now()->addDays(30)->format('d/m/Y'));
});

test('operators see only their own interventions', function () {
    ['owner' => $owner, 'site' => $site, 'member' => $member] = dashboardSetup();

    $operator = User::factory()->for($owner->tenant)->operator()->create();
    $owner->tenant->execute(fn () => $member->forceFill(['user_id' => $operator->id])->save());

    $this->actingAs($operator)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('I tuoi prossimi interventi')
        ->assertSee('18:30–20:30')
        ->assertSee($site->name);

    $otherOperator = User::factory()->for($owner->tenant)->operator()->create();
    $owner->tenant->execute(fn () => Employee::factory()->create()->forceFill(['user_id' => $otherOperator->id])->save());

    $this->actingAs($otherOperator)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('non hai interventi in programma')
        ->assertDontSee($site->name);
});
