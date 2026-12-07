<?php

namespace App\Tenancy;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Registra una nuova impresa: crea il tenant in prova, il suo titolare
 * e il catalogo attività di base, in un'unica transazione.
 */
class RegisterTenant
{
    public const TRIAL_DAYS = 30;

    public function __construct(public SeedDefaultActivities $seedDefaultActivities) {}

    /**
     * @param  array{company_name: string, vat_number: string, name: string, email: string, password: string}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $tenant = Tenant::create([
                'name' => $data['company_name'],
                'vat_number' => $data['vat_number'],
                'email' => $data['email'],
                'status' => 'trial',
            ]);

            $tenant->forceFill([
                'trial_ends_at' => now()->addDays(self::TRIAL_DAYS),
                'terms_accepted_at' => now(),
            ])->save();

            return $tenant->execute(function (Tenant $tenant) use ($data): User {
                $user = new User([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);

                $user->forceFill([
                    'tenant_id' => $tenant->getKey(),
                    'role' => Role::Owner,
                    'is_active' => true,
                ])->save();

                $this->seedDefaultActivities->handle();

                return $user;
            });
        });
    }
}
