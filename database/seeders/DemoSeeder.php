<?php

namespace Database\Seeders;

use App\Enums\AreaType;
use App\Enums\ClientType;
use App\Enums\Role;
use App\Models\Client;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\RegisterTenant;
use Illuminate\Database\Seeder;

/**
 * Impresa demo per lo sviluppo: titolare, capo squadra, operatore e alcuni clienti con sedi e ambienti.
 * Accessi (password "password"): demo@igienflow.test, caposquadra@igienflow.test, operatore@igienflow.test.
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
            'password' => 'password-rimossa',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        /** @var Tenant $tenant */
        $tenant = $owner->tenant;

        $this->createUser($tenant, 'Capo Squadra Demo', 'caposquadra@igienflow.test', Role::TeamLeader);
        $this->createUser($tenant, 'Operatore Demo', 'operatore@igienflow.test', Role::Operator);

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

        $this->command?->info('Impresa demo creata: demo@igienflow.test / password');
    }

    private function createUser(Tenant $tenant, string $name, string $email, Role $role): void
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => 'password-rimossa']);
        $user->forceFill([
            'tenant_id' => $tenant->id,
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();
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
}
