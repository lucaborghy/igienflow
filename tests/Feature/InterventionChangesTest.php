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
 * Oggi = lunedì 31 maggio 2027. Contratto attivo con visita ogni mercoledì alle 18:30 (regola festivi "lavora"),
 * squadra con un operatore e un secondo operatore libero. Il primo intervento è mercoledì 2 giugno.
 *
 * @return array{owner: User, contract: Contract, site: Site, team: Team, member: Employee, other: Employee, first: Intervention}
 */
function changesSetup(): array
{
    test()->travelTo(CarbonImmutable::parse('2027-05-31 09:00'));

    $owner = User::factory()->owner()->create();

    return ['owner' => $owner, ...$owner->tenant->execute(function () {
        $site = Site::factory()->for(Client::factory())->create(['patron_day' => null]);
        $member = Employee::factory()->create();
        $other = Employee::factory()->create();
        $team = Team::factory()->create();
        $team->syncMembers([$member->id], $member->id);

        $contract = Contract::factory()->for($site)->active()->create(['starts_on' => '2027-01-01', 'holiday_policy' => 'work']);
        $rule = $contract->visitRules()->make([
            'rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=WE',
            'starts_on' => '2027-01-01',
            'start_time' => '18:30',
            'duration_minutes' => 120,
            'is_active' => true,
        ]);
        $rule->forceFill(['default_team_id' => $team->id])->save();
        $contract->regenerateInterventions();

        return [
            'contract' => $contract, 'site' => $site, 'team' => $team, 'member' => $member, 'other' => $other,
            'first' => Intervention::orderBy('planned_start')->first(),
        ];
    })];
}

function inTenant(User $user, Closure $callback): mixed
{
    return $user->tenant->execute($callback);
}

test('moving and reassigning an intervention locks it against regeneration', function () {
    ['owner' => $owner, 'contract' => $contract, 'first' => $first, 'other' => $other] = changesSetup();

    $this->actingAs($owner)->get(route('interventions.edit', $first))->assertOk();

    $this->actingAs($owner)->put(route('interventions.update', $first), [
        'date' => '2027-06-03',
        'start_time' => '07:00',
        'planned_minutes' => 90,
        'team_id' => '',
        'employees' => [$other->id],
        'notes' => 'Chiavi in portineria',
    ])->assertRedirect(route('interventions.show', $first))->assertSessionHas('success');

    $first = inTenant($owner, fn () => $first->fresh('assignees'));
    expect($first->planned_start->format('Y-m-d H:i'))->toBe('2027-06-03 07:00')
        ->and($first->is_locked)->toBeTrue()
        ->and($first->team_id)->toBeNull()
        ->and($first->assignees->modelKeys())->toBe([$other->id])
        ->and($first->status)->toBe(InterventionStatus::Planned)
        ->and($first->original_date->toDateString())->toBe('2027-06-02');

    inTenant($owner, fn () => $contract->regenerateInterventions());

    $dates = inTenant($owner, fn () => Intervention::orderBy('planned_start')->get()->map(fn ($i) => $i->planned_start->toDateString())->all());
    expect($dates)->toHaveCount(8)
        ->and($dates[0])->toBe('2027-06-03')
        ->and($dates)->not->toContain('2027-06-02');
});

test('removing everyone from an intervention marks it for review', function () {
    ['owner' => $owner, 'first' => $first] = changesSetup();

    $this->actingAs($owner)->put(route('interventions.update', $first), [
        'date' => '2027-06-02', 'start_time' => '18:30', 'planned_minutes' => 120, 'team_id' => '', 'employees' => [],
    ])->assertSessionHasNoErrors();

    expect(inTenant($owner, fn () => $first->fresh()->status))->toBe(InterventionStatus::NeedsReview);
});

test('a cancelled intervention stays cancelled and can be restored', function () {
    ['owner' => $owner, 'contract' => $contract, 'first' => $first] = changesSetup();

    $this->actingAs($owner)->post(route('interventions.cancellation.store', $first), ['cancellation_reason' => 'Chiusura straordinaria'])
        ->assertSessionHas('success');

    inTenant($owner, fn () => $contract->regenerateInterventions());

    $first = inTenant($owner, fn () => $first->fresh());
    expect($first->status)->toBe(InterventionStatus::Cancelled)
        ->and($first->cancellation_reason)->toBe('Chiusura straordinaria')
        ->and(inTenant($owner, fn () => Intervention::count()))->toBe(8);

    // Un annullato non si sposta: va prima ripristinato.
    $this->actingAs($owner)->get(route('interventions.edit', $first))->assertForbidden();

    $this->actingAs($owner)->delete(route('interventions.cancellation.destroy', $first))->assertSessionHas('success');
    expect(inTenant($owner, fn () => $first->fresh()->status))->toBe(InterventionStatus::Planned);
});

test('a modified intervention can return to the automatic schedule', function () {
    ['owner' => $owner, 'first' => $first, 'team' => $team] = changesSetup();

    $this->actingAs($owner)->put(route('interventions.update', $first), [
        'date' => '2027-06-04', 'start_time' => '08:00', 'planned_minutes' => 60, 'team_id' => '', 'employees' => [],
    ]);

    $this->actingAs($owner)->post(route('interventions.reset', $first))->assertSessionHas('success');

    $restored = inTenant($owner, fn () => Intervention::orderBy('planned_start')->first());
    expect($restored->planned_start->format('Y-m-d H:i'))->toBe('2027-06-02 18:30')
        ->and($restored->is_locked)->toBeFalse()
        ->and($restored->team_id)->toBe($team->id)
        ->and(inTenant($owner, fn () => Intervention::count()))->toBe(8);
});

test('owners can create an extra intervention that survives regeneration', function () {
    ['owner' => $owner, 'contract' => $contract, 'site' => $site, 'other' => $other] = changesSetup();

    $this->actingAs($owner)->get(route('interventions.create', ['sede' => $site->id, 'data' => '2027-06-05']))
        ->assertOk()->assertSee($site->name);

    $this->actingAs($owner)->post(route('interventions.store'), [
        'site_id' => $site->id,
        'contract_id' => $contract->id,
        'date' => '2027-06-05',
        'start_time' => '09:00',
        'planned_minutes' => 180,
        'employees' => [$other->id],
        'extra_price' => '1.150,50',
        'activities' => "Lavaggio vetrate esterne\n\nCeratura pavimenti",
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    inTenant($owner, fn () => $contract->regenerateInterventions());

    $extra = inTenant($owner, fn () => Intervention::where('type', Intervention::TYPE_EXTRA)->with('tasks')->sole());
    expect($extra->is_locked)->toBeTrue()
        ->and($extra->planned_start->format('Y-m-d H:i'))->toBe('2027-06-05 09:00')
        ->and((string) $extra->extra_price)->toBe('1150.50')
        ->and($extra->status)->toBe(InterventionStatus::Planned)
        ->and($extra->tasks->pluck('activity_name')->all())->toBe(['Lavaggio vetrate esterne', 'Ceratura pavimenti'])
        ->and(inTenant($owner, fn () => Intervention::count()))->toBe(9);

    $this->actingAs($owner)->delete(route('interventions.destroy', $extra))->assertSessionHas('success');
    expect(inTenant($owner, fn () => Intervention::count()))->toBe(8);
});

test('an extra cannot use the contract of another site', function () {
    ['owner' => $owner, 'contract' => $contract] = changesSetup();
    $otherSite = inTenant($owner, fn () => Site::factory()->for(Client::factory())->create());

    $this->actingAs($owner)->post(route('interventions.store'), [
        'site_id' => $otherSite->id,
        'contract_id' => $contract->id,
        'date' => '2027-06-05',
        'start_time' => '09:00',
        'planned_minutes' => 60,
    ])->assertSessionHasErrors('contract_id');
});

test('regular interventions are cancelled, not deleted', function () {
    ['owner' => $owner, 'first' => $first] = changesSetup();

    $this->actingAs($owner)->delete(route('interventions.destroy', $first))->assertForbidden();
});

test('absences of team members are flagged as conflicts', function () {
    ['owner' => $owner, 'first' => $first, 'member' => $member] = changesSetup();

    inTenant($owner, fn () => $member->unavailabilities()->create([
        'starts_at' => '2027-06-01 00:00:00', 'ends_at' => '2027-06-04 23:59:59', 'reason' => 'vacation',
    ]));

    $this->actingAs($owner)->get(route('interventions.show', $first))
        ->assertOk()->assertSee('Conflitti di pianificazione')->assertSee($member->fullName().' è assente');

    $this->actingAs($owner)->get(route('calendar.index', ['settimana' => '2027-06-02']))
        ->assertOk()->assertSee('1 conflitto');
});

test('overlapping interventions for the same operator are flagged', function () {
    ['owner' => $owner, 'site' => $site, 'member' => $member] = changesSetup();

    $this->actingAs($owner)->post(route('interventions.store'), [
        'site_id' => $site->id,
        'date' => '2027-06-02',
        'start_time' => '18:00',
        'planned_minutes' => 60,
        'employees' => [$member->id],
    ])->assertSessionHas('warning');

    $conflicts = inTenant($owner, fn () => Intervention::conflictsFor(
        Intervention::whereDate('planned_start', '2027-06-02')->with(['site', 'team.members', 'assignees'])->get()
    ));

    expect($conflicts)->toHaveCount(2)
        ->and(collect($conflicts)->flatten()->first())->toContain('già impegnato');
});

test('operators, done interventions and other companies cannot be changed', function () {
    ['owner' => $owner, 'first' => $first] = changesSetup();

    $operator = User::factory()->for($owner->tenant)->operator()->create();
    $this->actingAs($operator)->get(route('interventions.edit', $first))->assertForbidden();
    $this->actingAs($operator)->get(route('interventions.create'))->assertForbidden();

    $teamLeader = User::factory()->for($owner->tenant)->teamLeader()->create();
    $this->actingAs($teamLeader)->get(route('interventions.edit', $first))->assertOk();

    inTenant($owner, fn () => $first->forceFill(['status' => InterventionStatus::Done])->save());
    $this->actingAs($owner)->get(route('interventions.edit', $first))->assertForbidden();
    $this->actingAs($owner)->post(route('interventions.cancellation.store', $first))->assertForbidden();

    $stranger = User::factory()->owner()->create();
    $this->actingAs($stranger)->get(route('interventions.edit', $first))->assertNotFound();
});
