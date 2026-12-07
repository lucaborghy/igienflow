<?php

use App\Enums\ClientType;
use App\Models\Area;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\BelongsToTenant;

/**
 * @return array{0: User, 1: Client, 2: Site}
 */
function ownerWithClientAndSite(): array
{
    $owner = User::factory()->owner()->create();

    [$client, $site] = $owner->tenant->execute(function () {
        $client = Client::factory()->create(['name' => 'Studio Rossi']);
        $site = Site::factory()->for($client)->create(['name' => 'Uffici via Garibaldi']);

        return [$client, $site];
    });

    return [$owner, $client, $site];
}

test('domain models of the registry use the tenant scope', function (string $model) {
    expect(class_uses_recursive($model))->toContain(BelongsToTenant::class);
})->with([Client::class, ClientContact::class, Site::class, Area::class]);

test('owners can create a client', function () {
    $owner = User::factory()->owner()->create();

    $response = $this->actingAs($owner)->post(route('clients.store'), [
        'type' => ClientType::Condominium->value,
        'name' => 'Condominio Le Palme',
        'tax_code' => '90012345678',
        'sdi_code' => 'abc1234',
        'billing_province' => 'me',
        'is_active' => '1',
    ]);

    $client = $owner->tenant->execute(fn () => Client::sole());

    $response->assertRedirect(route('clients.show', $client));
    expect($client->type)->toBe(ClientType::Condominium)
        ->and($client->sdi_code)->toBe('ABC1234')
        ->and($client->billing_province)->toBe('ME')
        ->and($client->tenant_id)->toBe($owner->tenant_id);
});

test('client data is validated', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('clients.store'), ['type' => 'company', 'name' => 'Prova', 'vat_number' => '123', 'sdi_code' => '12'])
        ->assertSessionHasErrors(['vat_number', 'sdi_code']);
});

test('clients can be searched and filtered by status', function () {
    $owner = User::factory()->owner()->create();
    $owner->tenant->execute(function () {
        Client::factory()->create(['name' => 'Farmacia Centrale']);
        Client::factory()->create(['name' => 'Palestra Fit']);
        Client::factory()->archived()->create(['name' => 'Bar Vecchio']);
    });

    $this->actingAs($owner)->get(route('clients.index', ['q' => 'farmacia']))
        ->assertOk()->assertSee('Farmacia Centrale')->assertDontSee('Palestra Fit');

    $this->actingAs($owner)->get(route('clients.index', ['stato' => 'archiviati']))
        ->assertOk()->assertSee('Bar Vecchio')->assertDontSee('Farmacia Centrale');
});

test('the first contact becomes primary and primary can be moved', function () {
    [$owner, $client] = ownerWithClientAndSite();

    $this->actingAs($owner)->post(route('clients.contacts.store', $client), ['name' => 'Anna Bianchi'])
        ->assertRedirect(route('clients.show', $client));
    $this->actingAs($owner)->post(route('clients.contacts.store', $client), ['name' => 'Marco Neri', 'is_primary' => '1']);

    $contacts = $owner->tenant->execute(fn () => ClientContact::orderBy('name')->get()->pluck('is_primary', 'name')->all());

    expect($contacts)->toBe(['Anna Bianchi' => false, 'Marco Neri' => true]);
});

test('owners can create a site with its patron day', function () {
    [$owner, $client] = ownerWithClientAndSite();

    $response = $this->actingAs($owner)->post(route('clients.sites.store', $client), [
        'name' => 'Magazzino',
        'address' => 'Via del Porto 3',
        'city' => 'Messina',
        'postal_code' => '98122',
        'province' => 'me',
        'patron_day_number' => '3',
        'patron_month' => '6',
        'access_from' => '19:00',
        'access_to' => '22:30',
    ]);

    $site = $owner->tenant->execute(fn () => Site::where('name', 'Magazzino')->sole());

    $response->assertRedirect(route('sites.show', $site));
    expect($site->patron_day)->toBe('06-03')
        ->and($site->province)->toBe('ME')
        ->and($site->status)->toBe('active');

    $this->actingAs($owner)->get(route('sites.show', $site))->assertOk()->assertSee('3 giugno');
});

test('a patron day needs both day and month', function () {
    [$owner, $client] = ownerWithClientAndSite();

    $this->actingAs($owner)
        ->post(route('clients.sites.store', $client), ['name' => 'X', 'address' => 'Via Y', 'city' => 'Z', 'patron_day_number' => '3'])
        ->assertSessionHasErrors('patron_month');
});

test('owners can add and remove areas of a site', function () {
    [$owner, , $site] = ownerWithClientAndSite();

    $this->actingAs($owner)
        ->post(route('sites.areas.store', $site), ['name' => 'Bagni piano terra', 'type' => 'bathroom', 'square_meters' => '24'])
        ->assertRedirect(route('sites.show', $site));

    $area = $owner->tenant->execute(fn () => Area::sole());
    expect($area->site_id)->toBe($site->id)->and((float) $area->square_meters)->toBe(24.0);

    $this->actingAs($owner)->delete(route('areas.destroy', $area))->assertRedirect(route('sites.show', $site));
    expect($owner->tenant->execute(fn () => Area::count()))->toBe(0);
});

test('team leaders can view the registry but not change it', function () {
    [$owner, $client, $site] = ownerWithClientAndSite();
    $teamLeader = User::factory()->for($owner->tenant)->teamLeader()->create();

    $this->actingAs($teamLeader)->get(route('clients.index'))->assertOk();
    $this->actingAs($teamLeader)->get(route('clients.show', $client))->assertOk()->assertDontSee(route('clients.edit', $client));
    $this->actingAs($teamLeader)->get(route('sites.show', $site))->assertOk();

    $this->actingAs($teamLeader)->get(route('clients.create'))->assertForbidden();
    $this->actingAs($teamLeader)->put(route('clients.update', $client), ['type' => 'company', 'name' => 'X'])->assertForbidden();
    $this->actingAs($teamLeader)->post(route('clients.contacts.store', $client), ['name' => 'X'])->assertForbidden();
    $this->actingAs($teamLeader)->get(route('clients.sites.create', $client))->assertForbidden();
    $this->actingAs($teamLeader)->post(route('sites.areas.store', $site), ['name' => 'X'])->assertForbidden();
});

test('operators cannot access the registry', function () {
    [$owner, $client] = ownerWithClientAndSite();
    $operator = User::factory()->for($owner->tenant)->operator()->create();

    $this->actingAs($operator)->get(route('clients.index'))->assertForbidden();
    $this->actingAs($operator)->get(route('clients.show', $client))->assertForbidden();
});

test('another company registry is not reachable', function () {
    [, $clientB, $siteB] = ownerWithClientAndSite();
    $ownerA = User::factory()->owner()->create();

    [$contactB, $areaB] = Tenant::find($clientB->tenant_id)->execute(fn () => [
        ClientContact::factory()->for($clientB)->create(),
        Area::factory()->for($siteB)->create(),
    ]);

    $this->actingAs($ownerA)->get(route('clients.index'))->assertOk()->assertDontSee('Studio Rossi');
    $this->actingAs($ownerA)->get(route('clients.show', $clientB))->assertNotFound();
    $this->actingAs($ownerA)->get(route('sites.show', $siteB))->assertNotFound();
    $this->actingAs($ownerA)->get(route('contacts.edit', $contactB))->assertNotFound();
    $this->actingAs($ownerA)->get(route('areas.edit', $areaB))->assertNotFound();

    $this->actingAs($ownerA)
        ->post(route('clients.sites.store', $clientB), ['name' => 'Intrusa', 'address' => 'Via X', 'city' => 'Y'])
        ->assertNotFound();
    $this->actingAs($ownerA)->post(route('sites.areas.store', $siteB), ['name' => 'Intruso'])->assertNotFound();
    $this->actingAs($ownerA)->delete(route('areas.destroy', $areaB))->assertNotFound();

    expect(Tenant::find($clientB->tenant_id)->execute(fn () => [Site::count(), Area::count()]))->toBe([1, 1]);
});
