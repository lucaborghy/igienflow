<?php

use App\Enums\Role;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\EmployeeInvitation;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/**
 * Invia un invito tramite il controller e restituisce il token preso dall'email.
 *
 * @return array{0: User, 1: Employee, 2: string}
 */
function inviteEmployee(string $role = 'operator'): array
{
    Notification::fake();

    $owner = User::factory()->owner()->create();
    $employee = $owner->tenant->execute(fn () => Employee::factory()->create(['first_name' => 'Rosa', 'last_name' => 'Gallo', 'email' => null]));

    test()->actingAs($owner)
        ->post(route('employees.invitation.store', $employee), ['email' => 'Rosa.Gallo@Example.com', 'role' => $role])
        ->assertRedirect(route('employees.show', $employee));

    $token = null;
    Notification::assertSentOnDemand(EmployeeInvitation::class, function (EmployeeInvitation $notification, array $channels, AnonymousNotifiable $notifiable) use (&$token) {
        $token = $notification->token;

        return $notifiable->routes['mail'] === 'rosa.gallo@example.com';
    });

    auth()->logout();

    return [$owner, $employee, $token];
}

test('owners can invite an employee by email', function () {
    [$owner, $employee] = inviteEmployee();

    $invitation = $owner->tenant->execute(fn () => Invitation::sole());

    expect($invitation->role)->toBe(Role::Operator)
        ->and($invitation->accepted_at)->toBeNull()
        ->and($invitation->expires_at->isFuture())->toBeTrue()
        ->and($owner->tenant->execute(fn () => $employee->fresh()->email))->toBe('rosa.gallo@example.com');
});

test('only the hash of the token is stored', function () {
    [$owner, , $token] = inviteEmployee();

    $invitation = $owner->tenant->execute(fn () => Invitation::sole());

    expect($invitation->token_hash)->toBe(hash('sha256', $token))->not->toBe($token);
});

test('an invited employee can create the account and log in', function () {
    [$owner, $employee, $token] = inviteEmployee('team_leader');

    $this->get(route('invitations.accept', $token))->assertOk()->assertSee('Rosa Gallo');

    $this->post(route('invitations.accept.store', $token), [
        'name' => 'Rosa Gallo',
        'password' => 'password-sicura-123',
        'password_confirmation' => 'password-sicura-123',
    ])->assertRedirect(route('dashboard'));

    $user = User::where('email', 'rosa.gallo@example.com')->sole();

    $this->assertAuthenticatedAs($user);
    expect($user->tenant_id)->toBe($owner->tenant_id)
        ->and($user->role)->toBe(Role::TeamLeader)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($owner->tenant->execute(fn () => $employee->fresh()->user_id))->toBe($user->id);

    $this->get(route('dashboard'))->assertOk();
});

test('an invitation can be used only once', function () {
    [, , $token] = inviteEmployee();
    $data = ['name' => 'Rosa Gallo', 'password' => 'password-sicura-123', 'password_confirmation' => 'password-sicura-123'];

    $this->post(route('invitations.accept.store', $token), $data);
    auth()->logout();

    $this->get(route('invitations.accept', $token))->assertOk()->assertSee('Invito non valido');
    $this->post(route('invitations.accept.store', $token), $data)->assertStatus(410);
});

test('expired and revoked invitations are not valid', function () {
    [$owner, $employee, $token] = inviteEmployee();

    $this->travel(Invitation::VALID_DAYS + 1)->days();
    $this->get(route('invitations.accept', $token))->assertSee('Invito non valido');
    $this->travelBack();

    $this->actingAs($owner)->delete(route('employees.invitation.destroy', $employee));
    auth()->logout();
    $this->get(route('invitations.accept', $token))->assertSee('Invito non valido');
});

test('a new invitation replaces the previous one', function () {
    [$owner, $employee, $oldToken] = inviteEmployee();

    $this->actingAs($owner)->post(route('employees.invitation.store', $employee), ['email' => 'rosa@example.com', 'role' => 'operator']);
    auth()->logout();

    expect($owner->tenant->execute(fn () => Invitation::count()))->toBe(1);
    $this->get(route('invitations.accept', $oldToken))->assertSee('Invito non valido');
});

test('an email already used by an account cannot be invited', function () {
    $owner = User::factory()->owner()->create();
    User::factory()->create(['email' => 'preso@example.com']);
    $employee = $owner->tenant->execute(fn () => Employee::factory()->create());

    $this->actingAs($owner)
        ->post(route('employees.invitation.store', $employee), ['email' => 'preso@example.com', 'role' => 'operator'])
        ->assertSessionHasErrors('email');
});

test('owners can change the role of an account and disable it', function () {
    [$owner, $employee, $token] = inviteEmployee();
    $this->post(route('invitations.accept.store', $token), ['name' => 'Rosa Gallo', 'password' => 'password-sicura-123', 'password_confirmation' => 'password-sicura-123']);
    auth()->logout();

    $this->actingAs($owner)
        ->put(route('employees.access.update', $employee), ['role' => 'team_leader', 'is_active' => '0'])
        ->assertRedirect(route('employees.show', $employee));

    $user = User::where('email', 'rosa.gallo@example.com')->sole();
    expect($user->role)->toBe(Role::TeamLeader)->and($user->is_active)->toBeFalse();

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

test('the owner account cannot be managed from an employee page', function () {
    $owner = User::factory()->owner()->create();
    $employee = $owner->tenant->execute(fn () => Employee::factory()->create());
    $owner->tenant->execute(fn () => $employee->forceFill(['user_id' => $owner->id])->save());

    $this->actingAs($owner)
        ->put(route('employees.access.update', $employee), ['role' => 'operator', 'is_active' => '0'])
        ->assertNotFound();

    expect($owner->fresh()->role)->toBe(Role::Owner);
});
