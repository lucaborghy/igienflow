<?php

use App\Enums\ContractStatus;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractTask;
use App\Models\Employee;
use App\Models\Site;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VisitRule;
use App\Tenancy\BelongsToTenant;
use Illuminate\Support\Collection;

/**
 * Titolare con una sede (due ambienti), un'attività in catalogo e un contratto in bozza.
 *
 * @return array{owner: User, site: Site, areas: Collection, activity: Activity, contract: Contract}
 */
function contractSetup(): array
{
    $owner = User::factory()->owner()->create();

    return ['owner' => $owner, ...$owner->tenant->execute(function () {
        $site = Site::factory()->for(Client::factory())->create();
        $areas = Area::factory()->for($site)->count(2)->create();
        $activity = Activity::factory()->create(['name' => 'Lavaggio pavimenti']);
        $contract = Contract::factory()->for($site)->create(['number' => '2026/050']);

        return compact('site', 'areas', 'activity', 'contract');
    })];
}

/**
 * @return array<string, mixed>
 */
function contractPayload(array $overrides = []): array
{
    return array_merge([
        'number' => '2026/001',
        'billing_mode' => 'fixed',
        'monthly_fee' => '1.250,50',
        'starts_on' => '2027-01-01',
        'holiday_policy' => 'postpone',
        'auto_renew' => '1',
    ], $overrides);
}

test('contract models use the tenant scope', function (string $model) {
    expect(class_uses_recursive($model))->toContain(BelongsToTenant::class);
})->with([Contract::class, VisitRule::class, ContractTask::class]);

test('contract numbers are proposed per company and year', function () {
    $owner = User::factory()->owner()->create();
    $other = Tenant::factory()->create();

    $other->execute(fn () => Contract::factory()->for(Site::factory()->for(Client::factory()))->create(['number' => '2030/007']));

    $owner->tenant->execute(function () {
        expect(Contract::nextNumber(2030))->toBe('2030/001');

        Contract::factory()->for(Site::factory()->for(Client::factory()))->create(['number' => '2030/009']);

        expect(Contract::nextNumber(2030))->toBe('2030/010')
            ->and(Contract::nextNumber(2031))->toBe('2031/001');
    });
});

test('owners can create a draft contract for a site', function () {
    ['owner' => $owner, 'site' => $site] = contractSetup();

    $response = $this->actingAs($owner)->post(route('contracts.store'), contractPayload(['site_id' => $site->id]));

    $contract = $owner->tenant->execute(fn () => Contract::where('number', '2026/001')->sole());

    $response->assertRedirect(route('contracts.show', $contract));
    expect($contract->status)->toBe(ContractStatus::Draft)
        ->and($contract->site_id)->toBe($site->id)
        ->and((float) $contract->monthly_fee)->toBe(1250.5)
        ->and($contract->effective_from->toDateString())->toBe('2027-01-01')
        ->and($contract->version)->toBe(1);
});

test('the amount required depends on the billing mode', function (string $mode, array $extra, string $errorField) {
    ['owner' => $owner, 'site' => $site] = contractSetup();

    $this->actingAs($owner)
        ->post(route('contracts.store'), contractPayload(['site_id' => $site->id, 'billing_mode' => $mode, 'monthly_fee' => null, ...$extra]))
        ->assertSessionHasErrors($errorField);
})->with([
    'canone senza importo' => ['fixed', [], 'monthly_fee'],
    'a ore senza tariffa' => ['hourly', [], 'hourly_rate'],
    'a intervento senza prezzo' => ['per_visit', [], 'visit_price'],
    'misto senza extra' => ['mixed', ['monthly_fee' => '400'], 'hourly_rate'],
]);

test('amounts that do not belong to the billing mode are cleared', function () {
    ['owner' => $owner, 'contract' => $contract] = contractSetup();

    $this->actingAs($owner)->put(route('contracts.update', $contract), contractPayload([
        'number' => $contract->number, 'billing_mode' => 'hourly', 'hourly_rate' => '18', 'monthly_fee' => '500',
    ]))->assertRedirect(route('contracts.show', $contract));

    $contract = $owner->tenant->execute(fn () => $contract->fresh());
    expect($contract->monthly_fee)->toBeNull()->and((float) $contract->hourly_rate)->toBe(18.0);
});

test('a contract cannot be created for another company site', function () {
    ['owner' => $owner] = contractSetup();
    $foreignSite = Tenant::factory()->create()->execute(fn () => Site::factory()->for(Client::factory())->create());

    $this->actingAs($owner)
        ->post(route('contracts.store'), contractPayload(['site_id' => $foreignSite->id]))
        ->assertSessionHasErrors('site_id');
});

test('visit rules are saved as a recurrence rule', function () {
    ['owner' => $owner, 'contract' => $contract] = contractSetup();
    [$team, $employee] = $owner->tenant->execute(fn () => [Team::factory()->create(), Employee::factory()->create()]);

    $this->actingAs($owner)->post(route('contracts.visit-rules.store', $contract), [
        'name' => 'Pulizia serale',
        'frequency' => 'weekly',
        'days' => ['FR', 'MO', 'WE'],
        'interval' => '1',
        'starts_on' => '2027-01-01',
        'start_time' => '18:30',
        'duration_minutes' => '180',
        'default_team_id' => $team->id,
        'employees' => [$employee->id],
        'is_active' => '1',
    ])->assertRedirect(route('contracts.show', $contract));

    $rule = $owner->tenant->execute(fn () => VisitRule::with('employees')->sole());

    expect($rule->rrule)->toBe('FREQ=WEEKLY;INTERVAL=1;BYDAY=MO,WE,FR')
        ->and($rule->describe())->toBe('lunedì, mercoledì e venerdì, dalle 18:30 per 3 ore')
        ->and($rule->default_team_id)->toBe($team->id)
        ->and($rule->employees->modelKeys())->toBe([$employee->id]);
});

test('monthly visit rules and validation', function () {
    ['owner' => $owner, 'contract' => $contract] = contractSetup();
    $base = ['starts_on' => '2027-01-01', 'start_time' => '07:00', 'duration_minutes' => '60', 'is_active' => '1'];

    $this->actingAs($owner)
        ->post(route('contracts.visit-rules.store', $contract), [...$base, 'frequency' => 'weekly', 'days' => []])
        ->assertSessionHasErrors('days');

    $this->actingAs($owner)
        ->post(route('contracts.visit-rules.store', $contract), [...$base, 'frequency' => 'monthly', 'month_day' => '-1'])
        ->assertSessionHasNoErrors();

    $rule = $owner->tenant->execute(fn () => VisitRule::sole());
    expect($rule->rrule)->toBe('FREQ=MONTHLY;BYMONTHDAY=-1')
        ->and($rule->describe())->toBe('l\'ultimo giorno del mese, dalle 07:00 per 1 ora');
});

test('tasks must use areas of the contract site', function () {
    ['owner' => $owner, 'contract' => $contract, 'areas' => $areas, 'activity' => $activity] = contractSetup();
    $otherSiteArea = $owner->tenant->execute(fn () => Area::factory()->for(Site::factory()->for(Client::factory()))->create());

    $this->actingAs($owner)->post(route('contracts.tasks.store', $contract), [
        'activity_id' => $activity->id, 'area_id' => $areas->first()->id, 'frequency' => 'every_visit', 'estimated_minutes' => '20',
    ])->assertSessionHasNoErrors();

    $this->actingAs($owner)->post(route('contracts.tasks.store', $contract), [
        'activity_id' => $activity->id, 'area_id' => $otherSiteArea->id, 'frequency' => 'every_visit',
    ])->assertSessionHasErrors('area_id');

    $this->actingAs($owner)->post(route('contracts.tasks.store', $contract), [
        'activity_id' => $activity->id, 'frequency' => 'every_n_weeks', 'frequency_interval' => '3',
    ])->assertSessionHasNoErrors();

    $tasks = $owner->tenant->execute(fn () => ContractTask::orderBy('sort_order')->get());
    expect($tasks)->toHaveCount(2)
        ->and($tasks->last()->area_id)->toBeNull()
        ->and($tasks->last()->frequencyLabel())->toBe('Ogni 3 settimane');

    $this->actingAs($owner)->get(route('contracts.show', $contract))->assertOk()->assertSee('Intera sede')->assertSee('Lavaggio pavimenti');
});

test('a contract is activated only when complete', function () {
    ['owner' => $owner, 'contract' => $contract, 'activity' => $activity] = contractSetup();

    $this->actingAs($owner)
        ->put(route('contracts.status.update', $contract), ['status' => 'active'])
        ->assertSessionHasErrors('status');

    $owner->tenant->execute(function () use ($contract, $activity) {
        $contract->visitRules()->create(['rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=MO', 'starts_on' => '2027-01-01', 'start_time' => '18:00', 'duration_minutes' => 60, 'is_active' => true]);
        $contract->tasks()->create(['activity_id' => $activity->id, 'frequency' => 'every_visit']);
    });

    $this->actingAs($owner)
        ->put(route('contracts.status.update', $contract), ['status' => 'active'])
        ->assertSessionHasNoErrors();

    $contract = $owner->tenant->execute(fn () => $contract->fresh());
    expect($contract->status)->toBe(ContractStatus::Active)->and($contract->activated_at)->not->toBeNull();
});

test('status changes follow the allowed transitions', function () {
    ['owner' => $owner, 'site' => $site] = contractSetup();
    $contract = $owner->tenant->execute(fn () => Contract::factory()->for($site)->active()->create());

    $this->actingAs($owner)->put(route('contracts.status.update', $contract), ['status' => 'draft'])->assertSessionHasErrors('status');
    $this->actingAs($owner)->put(route('contracts.status.update', $contract), ['status' => 'suspended'])->assertSessionHasNoErrors();
    $this->actingAs($owner)->put(route('contracts.status.update', $contract), ['status' => 'terminated'])->assertSessionHasNoErrors();

    expect($owner->tenant->execute(fn () => $contract->fresh()->status))->toBe(ContractStatus::Terminated);

    // Un contratto cessato è in sola lettura.
    $this->actingAs($owner)->get(route('contracts.edit', $contract))->assertForbidden();
    $this->actingAs($owner)->get(route('contracts.show', $contract))->assertOk();
});

test('only drafts can be deleted', function () {
    ['owner' => $owner, 'site' => $site, 'contract' => $draft] = contractSetup();
    $active = $owner->tenant->execute(fn () => Contract::factory()->for($site)->active()->create());

    $this->actingAs($owner)->delete(route('contracts.destroy', $active))->assertForbidden();
    $this->actingAs($owner)->delete(route('contracts.destroy', $draft))->assertRedirect();

    expect($owner->tenant->execute(fn () => Contract::count()))->toBe(1);
});

test('team leaders can read contracts but not change them', function () {
    ['owner' => $owner, 'contract' => $contract] = contractSetup();
    $teamLeader = User::factory()->for($owner->tenant)->teamLeader()->create();

    $this->actingAs($teamLeader)->get(route('contracts.index', ['stato' => 'bozze']))->assertOk()->assertSee($contract->number);
    $this->actingAs($teamLeader)->get(route('contracts.show', $contract))->assertOk();
    $this->actingAs($teamLeader)->get(route('contracts.create'))->assertForbidden();
    $this->actingAs($teamLeader)->put(route('contracts.status.update', $contract), ['status' => 'active'])->assertForbidden();
    $this->actingAs($teamLeader)->get(route('contracts.visit-rules.create', $contract))->assertForbidden();
});

test('operators cannot see contracts', function () {
    $operator = User::factory()->operator()->create();

    $this->actingAs($operator)->get(route('contracts.index'))->assertForbidden();
});

test('another company contract is not reachable', function () {
    ['contract' => $foreign] = contractSetup();
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('contracts.show', $foreign))->assertNotFound();
    $this->actingAs($owner)->put(route('contracts.status.update', $foreign), ['status' => 'active'])->assertNotFound();
    $this->actingAs($owner)->post(route('contracts.tasks.store', $foreign), ['frequency' => 'every_visit'])->assertNotFound();
});
