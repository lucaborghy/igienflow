<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\SeedDefaultActivities;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Http;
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

describe('optional email updates at registration', function () {
    beforeEach(function () {
        config([
            'demo.trial_list.enabled' => true,
            'demo.trial_list.list_id' => 8,
            'demo.trial_list.doi_template_id' => 8,
            'services.brevo.key' => 'chiave-di-prova',
        ]);

        // Risposta di Brevo letta a ogni richiesta: un test può cambiarla prima di registrarsi.
        $this->brevoResponse = Http::response(null, 201);
        Http::fake(['api.brevo.com/*' => fn ($request) => $this->brevoResponse instanceof Closure ? ($this->brevoResponse)($request) : $this->brevoResponse]);
    });

    test('the owner who ticks the box is sent to the Brevo trial list with double opt-in', function () {
        $this->get('/register')->assertOk()->assertSee('name="marketing_consent"', false);

        $this->post('/register', registrationData(['marketing_consent' => '1']))
            ->assertRedirect(route('dashboard', absolute: false));

        Http::assertSent(fn ($request) => $request->url() === 'https://api.brevo.com/v3/contacts/doubleOptinConfirmation'
            && $request->hasHeader('api-key', 'chiave-di-prova')
            && $request['email'] === 'test@example.com'
            && $request['includeListIds'] === [8]
            && $request['templateId'] === 8
            && $request['attributes']['FONTE'] === 'igienflow-registrazione'
            && $request['attributes']['CONSENSO_VERSIONE'] === config('demo.trial_list.consent_version'));
    });

    test('the owner who does not tick the box is not sent to Brevo', function () {
        $this->post('/register', registrationData())->assertRedirect(route('dashboard', absolute: false));

        Http::assertNothingSent();
    });

    test('a Brevo error does not block the registration', function () {
        $this->brevoResponse = Http::response(['code' => 'invalid_parameter'], 400);

        $this->post('/register', registrationData(['marketing_consent' => '1']))
            ->assertRedirect(route('dashboard', absolute: false));

        expect(User::where('email', 'test@example.com')->exists())->toBeTrue();
    });
});
