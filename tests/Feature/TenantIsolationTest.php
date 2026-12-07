<?php

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\BelongsToTenant;
use App\Tenancy\MissingTenantException;
use Illuminate\Support\Facades\Storage;

/**
 * Crea due imprese con un titolare ciascuna e un'attività con lo stesso nome.
 *
 * @return array{0: User, 1: Activity, 2: Activity}
 */
function twoCompaniesWithActivities(): array
{
    [$tenantA, $tenantB] = Tenant::factory()->count(2)->create();

    $activityA = $tenantA->execute(fn () => Activity::factory()->create(['name' => 'Pulizia vetri A']));
    $activityB = $tenantB->execute(fn () => Activity::factory()->create(['name' => 'Pulizia vetri B']));

    $ownerA = User::factory()->for($tenantA)->owner()->create();

    return [$ownerA, $activityA, $activityB];
}

test('a company only sees its own activities', function () {
    [$ownerA] = twoCompaniesWithActivities();

    $this->actingAs($ownerA)
        ->get(route('activities.index'))
        ->assertOk()
        ->assertSee('Pulizia vetri A')
        ->assertDontSee('Pulizia vetri B');
});

test('another company activity is not found', function () {
    [$ownerA, , $activityB] = twoCompaniesWithActivities();

    $this->actingAs($ownerA)
        ->get(route('activities.edit', $activityB))
        ->assertNotFound();

    $this->actingAs($ownerA)
        ->put(route('activities.update', $activityB), ['name' => 'Rubata'])
        ->assertNotFound();

    expect(Tenant::find($activityB->tenant_id)->execute(fn () => $activityB->fresh()->name))
        ->toBe('Pulizia vetri B');
});

test('the same activity name is allowed in different companies', function () {
    [$ownerA] = twoCompaniesWithActivities();

    $this->actingAs($ownerA)
        ->post(route('activities.store'), ['name' => 'Pulizia vetri B', 'is_active' => '1'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('activities.index'));

    $this->actingAs($ownerA)
        ->post(route('activities.store'), ['name' => 'Pulizia vetri A'])
        ->assertSessionHasErrors('name');
});

test('domain queries without a current tenant are refused', function () {
    Activity::query()->get();
})->throws(MissingTenantException::class);

test('every model with a tenant_id uses the tenant scope', function (string $model) {
    expect(class_uses_recursive($model))->toContain(BelongsToTenant::class);
})->with([
    Activity::class,
]);

test('files are stored in the current company folder', function () {
    $tenant = Tenant::factory()->create();

    $path = $tenant->execute(fn () => Storage::disk('tenant')->path('documento.pdf'));

    expect(str_replace('\\', '/', $path))->toContain('tenants/'.$tenant->id.'/documento.pdf');
});

test('users without a company cannot open the application', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)->get(route('dashboard'))->assertForbidden();
});

test('users of a cancelled company are blocked', function () {
    $owner = User::factory()
        ->for(Tenant::factory()->state(['status' => 'cancelled']))
        ->owner()
        ->create();

    $this->actingAs($owner)->get(route('dashboard'))->assertForbidden();
});

test('read only companies cannot change data', function () {
    $owner = User::factory()->for(Tenant::factory()->readOnly())->owner()->create();

    $this->actingAs($owner)->get(route('activities.index'))->assertOk();

    $this->actingAs($owner)
        ->from(route('activities.create'))
        ->post(route('activities.store'), ['name' => 'Nuova attività'])
        ->assertRedirect(route('activities.create'))
        ->assertSessionHas('warning');

    expect($owner->tenant->execute(fn () => Activity::count()))->toBe(0);
});
