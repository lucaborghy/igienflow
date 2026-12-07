<?php

use App\Enums\InterventionStatus;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Intervention;
use App\Models\Tenant;
use App\Models\User;

/*
 * Dati inseriti dagli utenti (SEC-40…SEC-45): testi mostrati sempre come testo,
 * campi aggiunti a mano ignorati, token CSRF obbligatorio, numeri e date validati.
 */

const SCRIPT_PAYLOAD = '<script>alert(1)</script>';
const ATTRIBUTE_PAYLOAD = '"><img src=x onerror=alert(1)>';

test('user texts are always escaped', function () {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);

    $owner->tenant->execute(function () use ($data) {
        $data['client']->update(['name' => 'Cliente '.SCRIPT_PAYLOAD]);
        $data['site']->update(['name' => 'Sede '.ATTRIBUTE_PAYLOAD, 'access_notes' => 'Chiavi '.SCRIPT_PAYLOAD]);
        $data['team']->update(['name' => 'Squadra '.ATTRIBUTE_PAYLOAD]);
        $data['employee']->update(['first_name' => 'Mario '.SCRIPT_PAYLOAD]);
        $data['activity']->update(['name' => 'Vetri '.ATTRIBUTE_PAYLOAD]);
        $data['intervention']->update(['notes' => 'Note '.SCRIPT_PAYLOAD]);
        $data['intervention']->tasks()->create(['activity_name' => 'Attività '.ATTRIBUTE_PAYLOAD]);
    });

    $week = $data['intervention']->planned_start->toDateString();

    $pages = [
        route('dashboard'),
        route('clients.index'),
        route('clients.show', $data['client']),
        route('sites.show', $data['site']),
        route('teams.index'),
        route('employees.index'),
        route('employees.show', $data['employee']),
        route('activities.index'),
        route('contracts.show', $data['contract']),
        route('calendar.index', ['settimana' => $week]),
        route('calendar.index', ['settimana' => $week, 'vista' => 'operatori']),
        route('calendar.index', ['settimana' => $week, 'vista' => 'sedi']),
        route('interventions.show', $data['intervention']),
        route('interventions.edit', $data['intervention']),
    ];

    foreach ($pages as $page) {
        $this->actingAs($owner)->get($page)
            ->assertOk()
            ->assertDontSee(SCRIPT_PAYLOAD, false)
            ->assertDontSee('<img src=x onerror', false);
    }
});

test('the team colour accepts only the palette', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('teams.store'), ['name' => 'Squadra rossa', 'color' => 'red;background-image:url(https://esempio.it)'])
        ->assertSessionHasErrors('color');
});

test('forms without the csrf token are refused', function () {
    $owner = User::factory()->owner()->create();

    // Laravel salta il controllo del token durante i test: lo riattiviamo per questa richiesta.
    $this->app['env'] = 'local';

    try {
        $this->actingAs($owner)
            ->post(route('activities.store'), ['name' => 'Senza token', 'is_active' => '1'])
            ->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }

    expect($owner->tenant->execute(fn () => Activity::where('name', 'Senza token')->exists()))->toBeFalse();
});

test('fields added by hand are ignored', function () {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);
    $otherTenant = Tenant::factory()->create();

    $this->actingAs($owner)->post(route('activities.store'), [
        'name' => 'Attività con campi in più',
        'is_active' => '1',
        'tenant_id' => $otherTenant->id,
    ]);

    $this->actingAs($owner)->post(route('interventions.store'), [
        'site_id' => $data['site']->id,
        'team_id' => $data['team']->id,
        'date' => now()->addDay()->toDateString(),
        'start_time' => '09:00',
        'planned_minutes' => 60,
        'tenant_id' => $otherTenant->id,
        'type' => Intervention::TYPE_REGULAR,
        'status' => InterventionStatus::Done->value,
        'is_locked' => '0',
        'visit_rule_id' => $data['visitRule']->id,
    ])->assertSessionHasNoErrors();

    $this->actingAs($owner)->patch(route('profile.update'), [
        'name' => $owner->name,
        'email' => $owner->email,
        'role' => Role::SuperAdmin->value,
        'tenant_id' => $otherTenant->id,
        'is_active' => '0',
    ]);

    expect($otherTenant->execute(fn () => [Activity::count(), Intervention::count(), Client::count()]))->toBe([0, 0, 0]);

    $owner->tenant->execute(function () {
        expect(Activity::where('name', 'Attività con campi in più')->exists())->toBeTrue();

        $extra = Intervention::whereDate('planned_start', now()->addDay()->toDateString())->sole();
        expect($extra->type)->toBe(Intervention::TYPE_EXTRA)
            ->and($extra->status)->toBe(InterventionStatus::Planned)
            ->and($extra->is_locked)->toBeTrue()
            ->and($extra->visit_rule_id)->toBeNull();
    });

    $owner->refresh();
    expect($owner->role)->toBe(Role::Owner)
        ->and($owner->is_active)->toBeTrue()
        ->and($owner->tenant_id)->not->toBe($otherTenant->id);
});

test('invalid amounts, durations and dates are refused', function (array $override, string $field) {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);

    $this->actingAs($owner)->post(route('interventions.store'), [
        'site_id' => $data['site']->id,
        'team_id' => $data['team']->id,
        'date' => now()->addDay()->toDateString(),
        'start_time' => '09:00',
        'planned_minutes' => 60,
        ...$override,
    ])->assertSessionHasErrors($field);

    expect($owner->tenant->execute(fn () => Intervention::count()))->toBe(1);
})->with([
    'prezzo negativo' => [['extra_price' => '-100'], 'extra_price'],
    'prezzo non numerico' => [['extra_price' => 'abc'], 'extra_price'],
    'prezzo enorme' => [['extra_price' => '1e9'], 'extra_price'],
    'durata zero' => [['planned_minutes' => 0], 'planned_minutes'],
    'durata eccessiva' => [['planned_minutes' => 10000], 'planned_minutes'],
    'data impossibile' => [['date' => '2027-02-30'], 'date'],
    'ora impossibile' => [['start_time' => '25:00'], 'start_time'],
]);

test('contract amounts cannot be negative', function () {
    $owner = User::factory()->owner()->create();
    $data = companyWithEverything($owner);

    $this->actingAs($owner)
        ->post(route('contracts.store'), ['site_id' => $data['site']->id, 'billing_mode' => 'fixed', 'monthly_fee' => '-100'])
        ->assertSessionHasErrors('monthly_fee');
});

test('the calendar ignores malformed parameters', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('calendar.index', ['settimana' => 'pippo', 'vista' => SCRIPT_PAYLOAD]))
        ->assertOk()
        ->assertDontSee(SCRIPT_PAYLOAD, false);
});
