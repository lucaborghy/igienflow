<?php

use App\Enums\Role;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

/*
 * Accesso, sessioni e inviti (SEC-10…SEC-27). Inviti usati, scaduti, revocati, token salvato
 * come hash e gestione del titolare sono già in InvitationsTest.
 */

/**
 * @return array{0: User, 1: string}
 */
function issuedInvitation(): array
{
    $owner = User::factory()->owner()->create();

    $token = $owner->tenant->execute(function () use ($owner) {
        $employee = Employee::factory()->create(['email' => null]);

        return Invitation::issue($employee, 'nuovo.operatore@example.com', Role::Operator, $owner)[1];
    });

    return [$owner, $token];
}

test('login is blocked after five wrong passwords, even with the right one', function () {
    $user = User::factory()->owner()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'sbagliata']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('the login error does not reveal whether the email exists', function () {
    $user = User::factory()->owner()->create();

    // Stesso messaggio generico nei due casi: non si scopre quali email sono registrate.
    $this->post('/login', ['email' => $user->email, 'password' => 'sbagliata'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->post('/login', ['email' => 'nessuno@example.com', 'password' => 'sbagliata'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
});

test('after logout the internal pages require a new login', function () {
    $user = User::factory()->owner()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $this->post('/logout');
    $this->assertGuest();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('unverified users are sent to the email verification page', function () {
    $user = User::factory()->owner()->unverified()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('a role change applies from the next request', function () {
    $owner = User::factory()->owner()->create();
    $teamLeader = User::factory()->for($owner->tenant)->teamLeader()->create();

    $this->actingAs($teamLeader)->get(route('calendar.index'))->assertOk();

    // A ogni richiesta Laravel rilegge l'utente dal database: fresh() simula la richiesta successiva.
    $teamLeader->forceFill(['role' => Role::Operator])->save();

    $this->actingAs($teamLeader->fresh())->get(route('calendar.index'))->assertForbidden();
});

test('a disabled account is locked out from the next request', function () {
    $owner = User::factory()->owner()->create();
    $operator = User::factory()->for($owner->tenant)->operator()->create();

    $this->actingAs($operator)->get(route('dashboard'))->assertOk();

    $operator->forceFill(['is_active' => false])->save();

    $this->actingAs($operator->fresh())->get(route('dashboard'))->assertForbidden();
});

test('an altered invitation token is not valid', function () {
    [, $token] = issuedInvitation();

    $altered = substr($token, 0, -1).(str_ends_with($token, 'a') ? 'b' : 'a');

    $this->get(route('invitations.accept', $altered))->assertSee('Invito non valido')->assertDontSee('nuovo.operatore@example.com');
});

test('logged in users cannot open an invitation', function () {
    [$owner, $token] = issuedInvitation();

    $this->actingAs($owner)->get(route('invitations.accept', $token))->assertRedirect(route('dashboard'));
});

test('the invitation page is rate limited', function () {
    [, $token] = issuedInvitation();

    foreach (range(1, 20) as $attempt) {
        $this->get(route('invitations.accept', $token))->assertOk();
    }

    $this->get(route('invitations.accept', $token))->assertStatus(429);
});

test('an invitation needs a strong and confirmed password', function (string $password, string $confirmation) {
    [, $token] = issuedInvitation();

    $this->post(route('invitations.accept.store', $token), [
        'name' => 'Nuovo Operatore',
        'password' => $password,
        'password_confirmation' => $confirmation,
    ])->assertSessionHasErrors('password');

    expect(User::where('email', 'nuovo.operatore@example.com')->exists())->toBeFalse();
})->with([
    'troppo corta' => ['abc12', 'abc12'],
    'conferma diversa' => ['password-sicura-123', 'password-sicura-124'],
]);

test('the password reset page does not reveal whether the email exists', function () {
    Notification::fake();
    $user = User::factory()->owner()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));

    $this->post(route('password.email'), ['email' => 'nessuno@example.com'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));

    // Anche una seconda richiesta ravvicinata (invio rimandato) dà la stessa risposta.
    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

test('password reset requests are rate limited', function () {
    foreach (range(1, 6) as $attempt) {
        $this->post(route('password.email'), ['email' => "prova{$attempt}@example.com"]);
    }

    $this->post(route('password.email'), ['email' => 'prova7@example.com'])->assertStatus(429);
});
