<?php

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;

test('owners can manage the activity catalog', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('activities.create'))->assertOk();

    $this->actingAs($owner)
        ->post(route('activities.store'), [
            'name' => 'Lavaggio tende',
            'unit' => 'piece',
            'standard_minutes_per_unit' => '12.5',
            'is_active' => '1',
        ])
        ->assertRedirect(route('activities.index'));

    $activity = $owner->tenant->execute(fn () => Activity::sole());

    $this->actingAs($owner)
        ->put(route('activities.update', $activity), ['name' => 'Lavaggio tende e tendaggi'])
        ->assertRedirect(route('activities.index'));

    $activity = $owner->tenant->execute(fn () => $activity->fresh());

    expect($activity->name)->toBe('Lavaggio tende e tendaggi')
        ->and($activity->is_active)->toBeFalse();
});

test('team leaders can view but not change the catalog', function () {
    $teamLeader = User::factory()->teamLeader()->create();
    $activity = $teamLeader->tenant->execute(fn () => Activity::factory()->create());

    $this->actingAs($teamLeader)->get(route('activities.index'))->assertOk();
    $this->actingAs($teamLeader)->get(route('activities.create'))->assertForbidden();
    $this->actingAs($teamLeader)->post(route('activities.store'), ['name' => 'Prova'])->assertForbidden();
    $this->actingAs($teamLeader)->get(route('activities.edit', $activity))->assertForbidden();
});

test('operators cannot access the catalog', function () {
    $operator = User::factory()->operator()->create();

    $this->actingAs($operator)->get(route('activities.index'))->assertForbidden();
});

test('guests are redirected to login', function () {
    Tenant::factory()->create();

    $this->get(route('activities.index'))->assertRedirect(route('login'));
});
