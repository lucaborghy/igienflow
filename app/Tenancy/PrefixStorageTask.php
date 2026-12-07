<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\Storage;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Task di spatie/laravel-multitenancy: punta il disco "tenant" alla cartella dell'impresa corrente.
 * Da aggiungere in config/multitenancy.php → 'switch_tenant_tasks'.
 * Nel codice si usa sempre Storage::disk('tenant'), mai un percorso costruito a mano.
 *
 * Esempio per un disco locale; su S3 impostare invece 'prefix' => "tenants/{id}".
 */
class PrefixStorageTask implements SwitchTenantTask
{
    public function makeCurrent(IsTenant $tenant): void
    {
        config(['filesystems.disks.tenant.root' => storage_path('app/tenants/'.$tenant->getKey())]);
        Storage::forgetDisk('tenant');
    }

    public function forgetCurrent(): void
    {
        config(['filesystems.disks.tenant.root' => storage_path('app/landlord')]);
        Storage::forgetDisk('tenant');
    }
}
