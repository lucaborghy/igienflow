<?php

use App\Enums\InterventionStatus;
use App\Enums\UnavailabilityReason;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Intervention;
use App\Models\Site;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Un'impresa con un esemplare di ogni risorsa raggiungibile da un URL.
 * Le chiavi sono i nomi dei parametri delle rotte ({client}, {visitRule}, …):
 * i test di sicurezza le usano per costruire gli URL di tutte le rotte.
 *
 * @return array<string, Model>
 */
function companyWithEverything(User $owner): array
{
    return $owner->tenant->execute(function () {
        $activity = Activity::factory()->create();
        $client = Client::factory()->create();
        $contact = ClientContact::factory()->for($client)->create();
        $site = Site::factory()->for($client)->create(['patron_day' => null]);
        $area = Area::factory()->for($site)->create();

        $employee = Employee::factory()->create();
        $unavailability = $employee->unavailabilities()->create([
            'starts_at' => now()->addWeeks(2)->startOfDay(),
            'ends_at' => now()->addWeeks(2)->endOfDay(),
            'reason' => UnavailabilityReason::Vacation,
        ]);
        $team = Team::factory()->create();
        $team->syncMembers([$employee->id], $employee->id);

        $contract = Contract::factory()->for($site)->active()->create();
        $visitRule = $contract->visitRules()->make([
            'rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=MO',
            'starts_on' => now()->startOfMonth(),
            'start_time' => '18:00',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
        $visitRule->forceFill(['default_team_id' => $team->id])->save();
        $task = $contract->tasks()->create(['area_id' => $area->id, 'activity_id' => $activity->id, 'frequency' => 'every_visit']);

        $intervention = Intervention::create([
            'site_id' => $site->id,
            'contract_id' => $contract->id,
            'type' => Intervention::TYPE_EXTRA,
            'status' => InterventionStatus::Planned,
            'is_locked' => true,
            'planned_start' => now()->addDays(2)->setTime(9, 0),
            'planned_minutes' => 60,
            'team_id' => $team->id,
        ]);

        return compact('activity', 'client', 'contact', 'site', 'area', 'employee', 'unavailability', 'team', 'contract', 'visitRule', 'task', 'intervention');
    });
}
