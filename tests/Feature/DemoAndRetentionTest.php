<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/*
 * Versione dimostrativa pubblicata come caso studio: prova di 30 giorni, sola lettura,
 * cancellazione dei dati dopo altri 30 giorni, accessi demo condivisi ripristinati ogni notte.
 */

/**
 * @return list<string>
 */
function tablesWithTenantId(): array
{
    return collect(Schema::getTables())
        ->pluck('name')
        ->filter(fn (string $table) => Schema::hasColumn($table, 'tenant_id'))
        ->values()
        ->all();
}

function demoOwner(): User
{
    test()->seed(DemoSeeder::class);

    return User::where('email', 'demo@igienflow.test')->sole();
}

test('expired trials become read only with a deletion date', function () {
    $expired = Tenant::factory()->create(['status' => 'trial', 'trial_ends_at' => now()->subDay()]);
    $running = Tenant::factory()->create(['status' => 'trial', 'trial_ends_at' => now()->addDay()]);
    $demo = Tenant::factory()->create(['status' => 'trial', 'trial_ends_at' => now()->subDay(), 'is_demo' => true]);

    $this->artisan('tenants:expire-trials')->assertSuccessful();

    $expired->refresh();
    expect($expired->status)->toBe('read_only')
        ->and($expired->read_only_since)->not->toBeNull()
        ->and($expired->scheduled_deletion_at->toDateString())->toBe(now()->addDays(config('demo.retention_days'))->toDateString())
        ->and($running->fresh()->status)->toBe('trial')
        ->and($demo->fresh()->status)->toBe('trial');
});

test('companies past their deletion date are deleted with all their data', function () {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);
    $owner->tenant->execute(fn () => Invitation::issue($data['employee'], 'invitato@example.com', Role::Operator, $owner));
    $owner->tenant->forceFill(['status' => 'read_only', 'scheduled_deletion_at' => now()->subMinute()])->save();

    $survivor = User::factory()->owner()->create();
    companyWithEverything($survivor);

    $this->artisan('tenants:purge')->assertSuccessful();

    $leftovers = collect(tablesWithTenantId())
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->where('tenant_id', $owner->tenant_id)->count()])
        ->filter();

    expect($leftovers->all())->toBe([])
        ->and(Tenant::find($owner->tenant_id))->toBeNull()
        ->and(User::find($owner->id))->toBeNull()
        ->and($survivor->tenant->execute(fn () => Client::count()))->toBe(1);
});

test('the demo company is never deleted', function () {
    $owner = User::factory()->owner()->create();
    $owner->tenant->forceFill(['is_demo' => true, 'status' => 'read_only', 'scheduled_deletion_at' => now()->subDay()])->save();

    $this->artisan('tenants:purge')->assertSuccessful();

    expect(Tenant::find($owner->tenant_id))->not->toBeNull();
});

test('the nightly reset restores the demo company', function () {
    config(['demo.enabled' => true]);
    $owner = demoOwner();
    $tenant = $owner->tenant;

    expect($tenant->isDemo())->toBeTrue()
        ->and($tenant->status)->toBe('active')
        ->and(Hash::check(config('demo.password'), $owner->password))->toBeTrue();

    $tenant->execute(fn () => Client::factory()->create(['name' => 'Cliente aggiunto da un visitatore']));

    $this->artisan('demo:reset')->assertSuccessful();

    $owner = User::where('email', 'demo@igienflow.test')->sole();
    expect($owner->tenant->isDemo())->toBeTrue()
        ->and($owner->tenant->execute(fn () => Client::where('name', 'Cliente aggiunto da un visitatore')->exists()))->toBeFalse()
        ->and(User::whereIn('email', array_keys(config('demo.accounts')))->count())->toBe(3)
        ->and(Tenant::where('is_demo', true)->count())->toBe(1);
});

test('the demo reset does nothing without demo mode', function () {
    config(['demo.enabled' => false]);
    $owner = demoOwner();
    $owner->tenant->execute(fn () => Client::factory()->create(['name' => 'Resta']));

    $this->artisan('demo:reset')->assertSuccessful();

    expect($owner->tenant->execute(fn () => Client::where('name', 'Resta')->exists()))->toBeTrue();
});

test('shared demo accounts cannot be changed', function () {
    $owner = demoOwner();
    $employeeWithAccess = $owner->tenant->execute(fn () => Employee::whereNotNull('user_id')->first());
    $employeeWithoutAccess = $owner->tenant->execute(fn () => Employee::whereNull('user_id')->first());

    $this->actingAs($owner)->patch(route('profile.update'), ['name' => 'Cambiato', 'email' => 'altro@example.com'])->assertSessionHas('warning');
    $this->actingAs($owner)->put(route('password.update'), ['current_password' => config('demo.password'), 'password' => 'nuova-password-123', 'password_confirmation' => 'nuova-password-123'])->assertSessionHas('warning');
    $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => config('demo.password')])->assertSessionHas('warning');
    $this->actingAs($owner)->post(route('employees.invitation.store', $employeeWithoutAccess), ['email' => 'chiunque@example.com', 'role' => 'operator'])->assertSessionHas('warning');
    $this->actingAs($owner)->put(route('employees.access.update', $employeeWithAccess), ['role' => 'operator', 'is_active' => '0'])->assertSessionHas('warning');

    $owner->refresh();
    expect($owner->email)->toBe('demo@igienflow.test')
        ->and(Hash::check(config('demo.password'), $owner->password))->toBeTrue()
        ->and(User::where('email', 'caposquadra@igienflow.test')->sole()->is_active)->toBeTrue()
        ->and($owner->tenant->execute(fn () => Invitation::count()))->toBe(0);
});

test('the login page shows the demo accounts only in demo mode', function () {
    config(['demo.enabled' => false]);
    $this->get(route('login'))->assertOk()->assertDontSee('Prova subito con un accesso demo');

    config(['demo.enabled' => true, 'demo.password' => 'password-pubblica']);
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Prova subito con un accesso demo')
        ->assertSee('password-pubblica')
        ->assertSee('Capo squadra')
        ->assertSee('Versione dimostrativa');
});

test('the privacy page shows the configured controller', function () {
    config(['demo.privacy_controller' => 'Mario Bianchi', 'demo.privacy_email' => 'privacy@example.com']);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Informativa privacy')
        ->assertSee('Mario Bianchi')
        ->assertSee('privacy@example.com');

    $this->get(route('register'))->assertOk()->assertSee(route('privacy'));
});

test('registrations are rate limited', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('register'), ['email' => "prova{$attempt}@example.com"]);
    }

    $this->post(route('register'), ['email' => 'prova6@example.com'])->assertStatus(429);
});

test('invitations are limited per company and day', function () {
    $owner = User::factory()->owner()->create();
    $employee = $owner->tenant->execute(fn () => Employee::factory()->create(['email' => null]));

    foreach (range(1, config('demo.invitations_per_day')) as $attempt) {
        RateLimiter::hit('invitations:'.$owner->tenant_id, 86400);
    }

    $this->actingAs($owner)
        ->post(route('employees.invitation.store', $employee), ['email' => 'nuovo@example.com', 'role' => 'operator'])
        ->assertSessionHas('warning');

    expect($owner->tenant->execute(fn () => Invitation::count()))->toBe(0);
});

test('read only companies see the demo message and the deletion date', function () {
    config(['demo.enabled' => true]);
    $owner = User::factory()->for(Tenant::factory()->readOnly()->state(['scheduled_deletion_at' => now()->addDays(10)]))->owner()->create();

    $this->actingAs($owner)
        ->from(route('activities.create'))
        ->post(route('activities.store'), ['name' => 'Nuova'])
        ->assertSessionHas('warning', fn (string $message) => str_contains($message, 'progetto dimostrativo'));

    $this->actingAs($owner)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Sola lettura · dati cancellati il '.now()->addDays(10)->format('d/m/Y'));

    expect($owner->tenant->execute(fn () => Activity::where('name', 'Nuova')->exists()))->toBeFalse();
});
