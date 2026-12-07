<?php

use App\Models\Employee;
use App\Models\EmployeeUnavailability;
use App\Models\Invitation;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\BelongsToTenant;

test('employee and team models use the tenant scope', function (string $model) {
    expect(class_uses_recursive($model))->toContain(BelongsToTenant::class);
})->with([Employee::class, Team::class, EmployeeUnavailability::class, Invitation::class]);

test('owners can add and update an employee', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->post(route('employees.store'), [
        'first_name' => 'Maria',
        'last_name' => 'Russo',
        'weekly_hours' => '30',
        'is_active' => '1',
    ]);

    $employee = $owner->tenant->execute(fn () => Employee::sole());

    expect($employee->fullName())->toBe('Maria Russo')->and($employee->is_active)->toBeTrue();

    $this->actingAs($owner)
        ->put(route('employees.update', $employee), ['first_name' => 'Maria', 'last_name' => 'Russo', 'left_on' => now()->subDay()->toDateString(), 'is_active' => '1'])
        ->assertRedirect(route('employees.show', $employee));

    expect($owner->tenant->execute(fn () => $employee->fresh()->is_active))->toBeFalse();
});

test('a team gets its members and one leader', function () {
    $owner = User::factory()->owner()->create();
    [$anna, $luca] = $owner->tenant->execute(fn () => Employee::factory()->count(2)->create());

    $this->actingAs($owner)->post(route('teams.store'), [
        'name' => 'Squadra Mattina',
        'color' => Team::COLORS[1],
        'members' => [$anna->id, $luca->id],
        'leader_id' => $luca->id,
    ])->assertRedirect(route('teams.index'));

    $team = $owner->tenant->execute(fn () => Team::with('members')->sole());

    expect($team->members->modelKeys())->toEqualCanonicalizing([$anna->id, $luca->id])
        ->and($team->members->firstWhere('pivot.is_leader', true)->id)->toBe($luca->id);

    $this->actingAs($owner)->get(route('teams.index'))->assertOk()->assertSee('Squadra Mattina');
});

test('the team leader must be a member', function () {
    $owner = User::factory()->owner()->create();
    [$anna, $luca] = $owner->tenant->execute(fn () => Employee::factory()->count(2)->create());

    $this->actingAs($owner)
        ->post(route('teams.store'), ['name' => 'Sera', 'color' => Team::COLORS[0], 'members' => [$anna->id], 'leader_id' => $luca->id])
        ->assertSessionHasErrors('leader_id');
});

test('another company employees cannot be added to a team', function () {
    $owner = User::factory()->owner()->create();
    $foreign = Tenant::factory()->create()->execute(fn () => Employee::factory()->create());

    $this->actingAs($owner)
        ->post(route('teams.store'), ['name' => 'Intrusi', 'color' => Team::COLORS[0], 'members' => [$foreign->id]])
        ->assertSessionHasErrors('members.0');
});

test('owners can register and remove an unavailability', function () {
    $owner = User::factory()->owner()->create();
    $employee = $owner->tenant->execute(fn () => Employee::factory()->create());

    $this->actingAs($owner)->post(route('employees.unavailabilities.store', $employee), [
        'starts_on' => now()->addWeek()->toDateString(),
        'ends_on' => now()->addWeeks(2)->toDateString(),
        'reason' => 'vacation',
    ])->assertRedirect(route('employees.show', $employee));

    $unavailability = $owner->tenant->execute(fn () => EmployeeUnavailability::sole());
    expect($unavailability->starts_at->format('H:i'))->toBe('00:00')
        ->and($unavailability->ends_at->format('H:i'))->toBe('23:59');

    $this->actingAs($owner)->get(route('employees.show', $employee))->assertOk()->assertSee('Ferie');

    $this->actingAs($owner)->delete(route('unavailabilities.destroy', $unavailability));
    expect($owner->tenant->execute(fn () => EmployeeUnavailability::count()))->toBe(0);
});

test('team leaders can view employees and teams but not change them', function () {
    $owner = User::factory()->owner()->create();
    $teamLeader = User::factory()->for($owner->tenant)->teamLeader()->create();
    $employee = $owner->tenant->execute(fn () => Employee::factory()->create());

    $this->actingAs($teamLeader)->get(route('employees.index'))->assertOk();
    $this->actingAs($teamLeader)->get(route('employees.show', $employee))->assertOk();
    $this->actingAs($teamLeader)->get(route('teams.index'))->assertOk();

    $this->actingAs($teamLeader)->get(route('employees.create'))->assertForbidden();
    $this->actingAs($teamLeader)->get(route('teams.create'))->assertForbidden();
    $this->actingAs($teamLeader)->post(route('employees.invitation.store', $employee), ['email' => 'x@example.com', 'role' => 'operator'])->assertForbidden();
});

test('operators cannot access employees and teams', function () {
    $operator = User::factory()->operator()->create();

    $this->actingAs($operator)->get(route('employees.index'))->assertForbidden();
    $this->actingAs($operator)->get(route('teams.index'))->assertForbidden();
});

test('another company employee is not reachable', function () {
    $owner = User::factory()->owner()->create();
    $foreign = Tenant::factory()->create()->execute(fn () => Employee::factory()->create());

    $this->actingAs($owner)->get(route('employees.show', $foreign))->assertNotFound();
    $this->actingAs($owner)->post(route('employees.invitation.store', $foreign), ['email' => 'x@example.com', 'role' => 'operator'])->assertNotFound();
});
