<?php

use App\Enums\ContractStatus;
use App\Enums\InterventionStatus;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Holiday;
use App\Models\Intervention;
use App\Models\InterventionTask;
use App\Models\Site;
use App\Models\SiteClosure;
use App\Models\Team;
use App\Models\User;
use App\Models\VisitRule;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;

/**
 * Contratto attivo con una regola di visita. Oggi = lunedì 31 maggio 2027 (il 2 giugno è festa).
 *
 * @param  array<string, mixed>  $contract
 * @param  array<string, mixed>  $rule
 * @return array{owner: User, contract: Contract, rule: VisitRule, site: Site, team: Team}
 */
function generatorSetup(array $contract = [], array $rule = [], array $site = []): array
{
    test()->travelTo(CarbonImmutable::parse('2027-05-31 09:00'));

    $owner = User::factory()->owner()->create();

    return ['owner' => $owner, ...$owner->tenant->execute(function () use ($contract, $rule, $site) {
        $siteModel = Site::factory()->for(Client::factory())->create(['patron_day' => null, ...$site]);
        $team = Team::factory()->create();
        $contractModel = Contract::factory()->for($siteModel)->active()->create(['starts_on' => '2027-01-01', 'holiday_policy' => 'skip', ...$contract]);
        $ruleModel = $contractModel->visitRules()->make([
            'rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=WE',
            'starts_on' => '2027-01-01',
            'start_time' => '18:30',
            'duration_minutes' => 120,
            'is_active' => true,
            ...$rule,
        ]);
        $ruleModel->forceFill(['default_team_id' => $team->id])->save();

        return ['contract' => $contractModel, 'rule' => $ruleModel, 'site' => $siteModel, 'team' => $team];
    })];
}

/**
 * @return list<string>
 */
function plannedDates(User $owner): array
{
    return $owner->tenant->execute(fn () => Intervention::orderBy('planned_start')->get()->map(fn ($i) => $i->planned_start->toDateString())->all());
}

test('intervention models use the tenant scope', function (string $model) {
    expect(class_uses_recursive($model))->toContain(BelongsToTenant::class);
})->with([Intervention::class, InterventionTask::class, SiteClosure::class]);

test('easter and national holidays are computed', function () {
    expect(Holiday::easterSunday(2026)->toDateString())->toBe('2026-04-05')
        ->and(Holiday::easterSunday(2027)->toDateString())->toBe('2027-03-28')
        ->and(Holiday::italianHolidays(2027))->toHaveKeys(['2027-03-29', '2027-06-02', '2027-10-04', '2027-12-08']);
});

test('weekly rules respect the interval and the start week', function () {
    $rule = new VisitRule(['rrule' => 'FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,TH', 'starts_on' => '2027-01-04', 'start_time' => '08:00', 'duration_minutes' => 60]);

    $dates = collect($rule->occurrencesBetween(CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-01-31')))
        ->map->toDateString()->all();

    expect($dates)->toBe(['2027-01-04', '2027-01-07', '2027-01-18', '2027-01-21']);
});

test('monthly rules handle the last day of the month', function () {
    $rule = new VisitRule(['rrule' => 'FREQ=MONTHLY;BYMONTHDAY=-1', 'starts_on' => '2027-01-01', 'start_time' => '08:00', 'duration_minutes' => 60]);

    $dates = collect($rule->occurrencesBetween(CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-03-31')))
        ->map->toDateString()->all();

    expect($dates)->toBe(['2027-01-31', '2027-02-28', '2027-03-31']);
});

test('active contracts get eight weeks of interventions', function () {
    ['owner' => $owner, 'contract' => $contract] = generatorSetup(['holiday_policy' => 'work']);

    $owner->tenant->execute(fn () => $contract->regenerateInterventions());

    $dates = plannedDates($owner);

    // Orizzonte: da oggi (31/5) a +8 settimane (26/7); il mercoledì.
    expect($dates)->toHaveCount(8)
        ->and($dates[0])->toBe('2027-06-02')
        ->and(end($dates))->toBe('2027-07-21');

    $intervention = $owner->tenant->execute(fn () => Intervention::with('assignees')->first());
    expect($intervention->planned_start->format('H:i'))->toBe('18:30')
        ->and($intervention->status)->toBe(InterventionStatus::Planned)
        ->and($intervention->planned_minutes)->toBe(120);
});

test('generation is idempotent', function () {
    ['owner' => $owner, 'contract' => $contract] = generatorSetup();

    $owner->tenant->execute(fn () => $contract->regenerateInterventions());
    $first = plannedDates($owner);
    $owner->tenant->execute(fn () => $contract->regenerateInterventions());

    expect(plannedDates($owner))->toBe($first);
});

test('holiday policy decides what happens on a national holiday', function (string $policy, string $expected, bool $adjusted) {
    ['owner' => $owner, 'contract' => $contract] = generatorSetup(['holiday_policy' => $policy]);

    $owner->tenant->execute(fn () => $contract->regenerateInterventions());

    $first = $owner->tenant->execute(fn () => Intervention::orderBy('planned_start')->first());

    expect($first->planned_start->toDateString())->toBe($expected)
        ->and($first->holiday_adjusted)->toBe($adjusted);
})->with([
    'salta' => ['skip', '2027-06-09', false],
    'posticipa' => ['postpone', '2027-06-03', true],
    'anticipa' => ['anticipate', '2027-06-01', true],
    'lavora' => ['work', '2027-06-02', false],
]);

test('patron day and site closures are treated as holidays', function () {
    ['owner' => $owner, 'contract' => $contract, 'site' => $site] = generatorSetup(['holiday_policy' => 'work'], [], ['patron_day' => '06-09']);
    $contract->forceFill(['holiday_policy' => 'skip']);
    $owner->tenant->execute(function () use ($contract, $site) {
        $contract->save();
        $site->closures()->create(['starts_on' => '2027-06-14', 'ends_on' => '2027-06-20']);
        $contract->regenerateInterventions();
    });

    $dates = plannedDates($owner);

    expect($dates)->not->toContain('2027-06-02')   // Festa della Repubblica
        ->not->toContain('2027-06-09')                // santo patrono
        ->not->toContain('2027-06-16')                // chiusura della sede
        ->toContain('2027-06-23');
});

test('periodic tasks are attached to the right visits', function () {
    ['owner' => $owner, 'contract' => $contract] = generatorSetup(['holiday_policy' => 'work'], ['rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=MO,WE,FR']);

    $owner->tenant->execute(function () use ($contract) {
        $area = Area::factory()->for($contract->site)->create(['name' => 'Uffici']);
        $tasks = [
            ['Pavimenti', 'every_visit', null],
            ['Vetri', 'monthly', null],
            ['Scale', 'weekly', 5],
        ];
        foreach ($tasks as [$name, $frequency, $weekday]) {
            $activity = Activity::factory()->create(['name' => $name]);
            $contract->tasks()->create(['activity_id' => $activity->id, 'area_id' => $area->id, 'frequency' => $frequency, 'preferred_weekday' => $weekday]);
        }
        $contract->regenerateInterventions();
    });

    $tasksByDate = $owner->tenant->execute(fn () => Intervention::with('tasks')->orderBy('planned_start')->get()
        ->mapWithKeys(fn ($i) => [$i->planned_start->toDateString() => $i->tasks->pluck('activity_name')->all()]));

    // Pavimenti a ogni visita.
    expect(collect($tasksByDate)->every(fn ($names) => in_array('Pavimenti', $names, true)))->toBeTrue();
    // Vetri: prima visita di giugno (mer 2) e di luglio (ven 2); a maggio la prima visita è già passata.
    expect(collect($tasksByDate)->filter(fn ($names) => in_array('Vetri', $names, true))->keys()->all())->toBe(['2027-06-02', '2027-07-02']);
    // Scale: ogni settimana il venerdì.
    expect(collect($tasksByDate)->filter(fn ($names) => in_array('Scale', $names, true))->keys()
        ->every(fn ($date) => CarbonImmutable::parse($date)->isFriday()))->toBeTrue();
    expect($tasksByDate['2027-06-04'])->toContain('Scale');
});

test('locked interventions survive regeneration', function () {
    ['owner' => $owner, 'contract' => $contract, 'rule' => $rule] = generatorSetup(['holiday_policy' => 'work']);

    $owner->tenant->execute(function () use ($contract, $rule) {
        $contract->regenerateInterventions();
        Intervention::orderBy('planned_start')->first()->forceFill([
            'planned_start' => '2027-06-02 07:00:00',
            'is_locked' => true,
        ])->save();

        $rule->forceFill(['start_time' => '20:00'])->save();
        $contract->regenerateInterventions();
    });

    $times = $owner->tenant->execute(fn () => Intervention::orderBy('planned_start')->get()->map(fn ($i) => $i->planned_start->format('Y-m-d H:i'))->all());

    expect($times[0])->toBe('2027-06-02 07:00')
        ->and($times[1])->toBe('2027-06-09 20:00')
        ->and($times)->toHaveCount(8);
});

test('suspending a contract removes future unlocked interventions', function () {
    ['owner' => $owner, 'contract' => $contract] = generatorSetup();
    $owner->tenant->execute(fn () => $contract->regenerateInterventions());
    expect(plannedDates($owner))->not->toBeEmpty();

    $this->actingAs($owner)
        ->put(route('contracts.status.update', $contract), ['status' => 'suspended'])
        ->assertSessionHasNoErrors();

    expect(plannedDates($owner))->toBeEmpty()
        ->and($owner->tenant->execute(fn () => $contract->fresh()->status))->toBe(ContractStatus::Suspended);
});

test('interventions without team or operators need review', function () {
    ['owner' => $owner, 'contract' => $contract, 'rule' => $rule] = generatorSetup(['holiday_policy' => 'work']);

    $owner->tenant->execute(function () use ($contract, $rule) {
        $rule->forceFill(['default_team_id' => null])->save();
        $contract->regenerateInterventions();
    });

    expect($owner->tenant->execute(fn () => Intervention::where('status', 'needs_review')->count()))->toBe(8);
});

test('a visit rule with history is deactivated instead of deleted', function () {
    ['owner' => $owner, 'contract' => $contract, 'rule' => $rule] = generatorSetup(['holiday_policy' => 'work']);
    $owner->tenant->execute(fn () => $contract->regenerateInterventions());

    // Una settimana dopo il primo intervento è nel passato.
    $this->travelTo(CarbonImmutable::parse('2027-06-07 09:00'));

    $this->actingAs($owner)->delete(route('visit-rules.destroy', $rule))->assertSessionHas('warning');

    $rule = $owner->tenant->execute(fn () => $rule->fresh());
    expect($rule)->not->toBeNull()
        ->and($rule->is_active)->toBeFalse()
        ->and(plannedDates($owner))->toBe(['2027-06-02']);
});

test('the nightly command generates interventions for every company', function () {
    ['owner' => $owner] = generatorSetup();

    $this->artisan('interventions:generate')->assertSuccessful();

    // Regola "salta": il 2 giugno è festa, restano 7 mercoledì.
    expect(plannedDates($owner))->toHaveCount(7);
});

test('the calendar shows the week for owners and team leaders', function () {
    ['owner' => $owner, 'contract' => $contract, 'team' => $team, 'site' => $site] = generatorSetup();
    $owner->tenant->execute(fn () => $contract->regenerateInterventions());
    $teamLeader = User::factory()->for($owner->tenant)->teamLeader()->create();

    $this->actingAs($owner)->get(route('calendar.index', ['settimana' => '2027-06-09']))
        ->assertOk()->assertSee($team->name)->assertSee($site->name)->assertSee('18:30');

    $this->actingAs($teamLeader)->get(route('calendar.index', ['vista' => 'sedi', 'settimana' => '2027-06-09']))
        ->assertOk()->assertSee($site->name);

    $intervention = $owner->tenant->execute(fn () => Intervention::first());
    $this->actingAs($owner)->get(route('interventions.show', $intervention))->assertOk()->assertSee($site->name);
});

test('operators and other companies cannot see the calendar', function () {
    ['owner' => $owner, 'contract' => $contract] = generatorSetup();
    $owner->tenant->execute(fn () => $contract->regenerateInterventions());
    $intervention = $owner->tenant->execute(fn () => Intervention::first());

    $operator = User::factory()->for($owner->tenant)->operator()->create();
    $this->actingAs($operator)->get(route('calendar.index'))->assertForbidden();

    $stranger = User::factory()->owner()->create();
    $this->actingAs($stranger)->get(route('interventions.show', $intervention))->assertNotFound();
});
