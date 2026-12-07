<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\SeedDefaultActivities;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

/**
 * @param  array<string, string|null>  $overrides
 * @return array<string, string|null>
 */
function registrationData(array $overrides = []): array
{
    return array_merge([
        'company_name' => 'Pulizie Rapide Srl',
        'vat_number' => '01234567890',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ], $overrides);
}

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new companies can register with their owner', function () {
    $response = $this->post('/register', registrationData());

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $tenant = Tenant::sole();
    $user = User::sole();

    expect($tenant->name)->toBe('Pulizie Rapide Srl')
        ->and($tenant->status)->toBe('trial')
        ->and($tenant->trial_ends_at)->not->toBeNull()
        ->and($tenant->terms_accepted_at)->not->toBeNull()
        ->and($user->tenant_id)->toBe($tenant->id)
        ->and($user->role)->toBe(Role::Owner);

    $activities = $tenant->execute(fn () => Activity::count());
    expect($activities)->toBe(count(SeedDefaultActivities::DEFAULTS));
});

test('registered owner must confirm the email before opening the dashboard', function () {
    Notification::fake();

    $this->post('/register', registrationData());

    $user = User::sole();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

    $user->markEmailAsVerified();
    $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
});

test('registration requires accepting the terms', function () {
    $response = $this->post('/register', registrationData(['terms' => null]));

    $response->assertSessionHasErrors('terms');
    $this->assertGuest();
    expect(Tenant::count())->toBe(0);
});

test('registration requires a valid vat number', function () {
    $response = $this->post('/register', registrationData(['vat_number' => '12345']));

    $response->assertSessionHasErrors('vat_number');
    expect(Tenant::count())->toBe(0);
});
