<?php

namespace Database\Seeders;

use App\Enums\AreaType;
use App\Enums\ClientType;
use App\Enums\ContractStatus;
use App\Enums\Role;
use App\Enums\TaskFrequency;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Site;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\RegisterTenant;
use Illuminate\Database\Seeder;

/**
 * Impresa demo per lo sviluppo: titolare, capo squadra, operatore, dipendenti e squadre,
 * alcuni clienti con sedi e ambienti, un contratto attivo per ogni sede con i suoi interventi in calendario.
 * Accessi: demo@igienflow.test, caposquadra@igienflow.test, operatore@igienflow.test; password in config('demo.password') (DEMO_PASSWORD).
 *
 * Non usa WithoutModelEvents: BelongsToTenant e gli ULID si basano sugli eventi dei modelli.
 */
class DemoSeeder extends Seeder
{
    public function run(RegisterTenant $registerTenant): void
    {
        if (User::where('email', 'demo@igienflow.test')->exists()) {
            $this->command?->info('Impresa demo già presente: nessuna modifica.');

            return;
        }

        $owner = $registerTenant->handle([
            'company_name' => 'Pulizie Demo Srl',
            'vat_number' => '01234567890',
            'name' => 'Titolare Demo',
            'email' => 'demo@igienflow.test',
            'password' => config('demo.password'),
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        /** @var Tenant $tenant */
        $tenant = $owner->tenant;

        // Impresa demo condivisa: attiva, esclusa da scadenza della prova e cancellazione.
        $tenant->forceFill(['is_demo' => true, 'status' => 'active', 'trial_ends_at' => null])->save();

        $teamLeader = $this->createUser($tenant, 'Capo Squadra Demo', 'caposquadra@igienflow.test', Role::TeamLeader);
        $operator = $this->createUser($tenant, 'Operatore Demo', 'operatore@igienflow.test', Role::Operator);

        $tenant->execute(fn () => $this->createEmployeesAndTeams($teamLeader, $operator));

        $tenant->execute(function () {
            $this->createClient(
                client: ['type' => ClientType::Company, 'name' => 'Studio Commercialisti Associati', 'vat_number' => '02345678901', 'sdi_code' => 'M5UXCR1', 'email' => 'segreteria@studio-demo.test'],
                contact: ['name' => 'Giulia Ferri', 'role' => 'Office manager', 'email' => 'g.ferri@studio-demo.test'],
                site: ['name' => 'Sede principale', 'address' => 'Via Garibaldi 120', 'city' => 'Messina', 'postal_code' => '98122', 'province' => 'ME', 'patron_day' => '06-03', 'access_from' => '18:30', 'access_to' => '21:30'],
                areas: [
                    ['Uffici open space', AreaType::Office, 'Primo piano', 180],
                    ['Sala riunioni', AreaType::Office, 'Primo piano', 35],
                    ['Bagni', AreaType::Bathroom, 'Primo piano', 18],
                    ['Area break', AreaType::Kitchen, 'Primo piano', 15],
                ],
            );

            $this->createClient(
                client: ['type' => ClientType::Condominium, 'name' => 'Condominio Le Palme', 'tax_code' => '97012345678'],
                contact: ['name' => 'Studio Amministrazioni Demo', 'role' => 'Amministratore', 'phone' => '090 1234567'],
                site: ['name' => 'Condominio Le Palme', 'address' => 'Viale della Libertà 45', 'city' => 'Messina', 'postal_code' => '98121', 'province' => 'ME', 'patron_day' => '06-03'],
                areas: [
                    ['Androne', AreaType::Stairs, 'Piano terra', 40],
                    ['Scale scala A', AreaType::Stairs, null, 90],
                    ['Scale scala B', AreaType::Stairs, null, 90],
                    ['Cortile', AreaType::Outdoor, 'Piano terra', 200],
                ],
            );

            $this->createClient(
                client: ['type' => ClientType::Company, 'name' => 'Palestra Demo Fitness', 'vat_number' => '03456789012', 'email' => 'info@palestra-demo.test'],
                contact: ['name' => 'Luca Marino', 'role' => 'Titolare', 'phone' => '333 1234567'],
                site: ['name' => 'Palestra', 'address' => 'Via Roma 8', 'city' => 'Milazzo', 'postal_code' => '98057', 'province' => 'ME', 'access_from' => '06:00', 'access_to' => '08:00'],
                areas: [
                    ['Sala attrezzi', AreaType::Other, 'Piano terra', 250],
                    ['Spogliatoi', AreaType::Bathroom, 'Piano terra', 60],
                    ['Reception', AreaType::Office, 'Piano terra', 20],
                ],
            );
        });

        $tenant->execute(fn () => $this->createContracts());

        $this->command?->info('Impresa demo creata: accedi con demo@igienflow.test');
    }

    private function createUser(Tenant $tenant, string $name, string $email, Role $role): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => config('demo.password')]);
        $user->forceFill([
            'tenant_id' => $tenant->id,
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    /**
     * Sei dipendenti (due collegati agli account demo) divisi in due squadre.
     */
    private function createEmployeesAndTeams(User $teamLeader, User $operator): void
    {
        $employee = function (string $firstName, string $lastName, int $hours, ?User $user = null): Employee {
            $employee = Employee::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $user?->email,
                'weekly_hours' => $hours,
                'hired_on' => now()->subYears(2)->startOfMonth(),
                'is_active' => true,
            ]);

            if ($user) {
                $employee->forceFill(['user_id' => $user->getKey()])->save();
            }

            return $employee;
        };

        $capo = $employee('Capo Squadra', 'Demo', 40, $teamLeader);
        $operatore = $employee('Operatore', 'Demo', 30, $operator);
        $sara = $employee('Sara', 'Lombardo', 25);
        $giuseppe = $employee('Giuseppe', 'Costa', 30);
        $elena = $employee('Elena', 'Greco', 20);
        $antonio = $employee('Antonio', 'Bruno', 38);

        Team::create(['name' => 'Squadra Sera', 'color' => Team::COLORS[0], 'is_active' => true])
            ->syncMembers([$capo->id, $operatore->id, $sara->id], $capo->id);

        Team::create(['name' => 'Squadra Mattina', 'color' => Team::COLORS[1], 'is_active' => true])
            ->syncMembers([$giuseppe->id, $elena->id, $antonio->id], $antonio->id);
    }

    /**
     * @param  array<string, mixed>  $client
     * @param  array<string, mixed>  $contact
     * @param  array<string, mixed>  $site
     * @param  list<array{0: string, 1: AreaType, 2: string|null, 3: int}>  $areas
     */
    private function createClient(array $client, array $contact, array $site, array $areas): void
    {
        $clientModel = Client::create([...$client, 'is_active' => true]);
        $clientModel->contacts()->create($contact)->makePrimary();

        $siteModel = $clientModel->sites()->create([...$site, 'status' => 'active']);

        foreach ($areas as $index => [$name, $type, $floor, $squareMeters]) {
            $siteModel->areas()->create([
                'name' => $name,
                'type' => $type,
                'floor' => $floor,
                'square_meters' => $squareMeters,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Un contratto attivo per sede: visite serali lun-mer-ven con la Squadra Sera,
     * attività per ambiente scelte in base al tipo di ambiente.
     */
    private function createContracts(): void
    {
        $activities = Activity::pluck('id', 'name');
        $team = Team::where('name', 'Squadra Sera')->first();

        $byType = [
            'office' => [['Spolveratura superfici', TaskFrequency::EveryVisit, 30], ['Aspirazione pavimenti e moquette', TaskFrequency::EveryVisit, 25], ['Svuotamento cestini', TaskFrequency::EveryVisit, 10], ['Pulizia vetri', TaskFrequency::Monthly, 40]],
            'bathroom' => [['Sanificazione bagni', TaskFrequency::EveryVisit, 20]],
            'kitchen' => [['Pulizia cucina e area break', TaskFrequency::EveryVisit, 15]],
            'stairs' => [['Pulizia scale', TaskFrequency::Weekly, 40], ['Lavaggio pavimenti', TaskFrequency::Weekly, 30]],
            'outdoor' => [['Lavaggio pavimenti', TaskFrequency::Monthly, 60]],
            'other' => [['Lavaggio pavimenti', TaskFrequency::EveryVisit, 45]],
        ];

        $fees = [450, 380, 620];

        Site::with('areas')->orderBy('name')->get()->each(function (Site $site, int $index) use ($activities, $team, $byType, $fees) {
            $contract = $site->contracts()->create([
                'number' => Contract::nextNumber(),
                'billing_mode' => 'mixed',
                'monthly_fee' => $fees[$index % count($fees)],
                'hourly_rate' => 18,
                'starts_on' => now()->startOfMonth(),
                'auto_renew' => true,
                'notice_days' => 60,
                'holiday_policy' => 'postpone',
            ]);

            $rule = $contract->visitRules()->make([
                'name' => 'Pulizia ordinaria',
                'rrule' => 'FREQ=WEEKLY;INTERVAL=1;BYDAY=MO,WE,FR',
                'starts_on' => $contract->starts_on,
                'start_time' => $site->access_from ?? '18:30',
                'duration_minutes' => 150,
                'is_active' => true,
            ]);
            $rule->forceFill(['default_team_id' => $team?->id])->save();

            $order = 0;
            foreach ($site->areas as $area) {
                foreach ($byType[$area->type?->value ?? 'other'] ?? [] as [$activityName, $frequency, $minutes]) {
                    if (! isset($activities[$activityName])) {
                        continue;
                    }

                    $contract->tasks()->create([
                        'area_id' => $area->id,
                        'activity_id' => $activities[$activityName],
                        'frequency' => $frequency,
                        'estimated_minutes' => $minutes,
                        'sort_order' => $order++,
                    ]);
                }
            }

            $contract->forceFill(['status' => ContractStatus::Active, 'activated_at' => now()])->save();
            $contract->regenerateInterventions();
        });
    }
}
