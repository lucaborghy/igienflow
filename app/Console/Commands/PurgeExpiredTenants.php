<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Tenancy\DeleteTenant;
use Illuminate\Console\Command;

/**
 * Cancella definitivamente le imprese arrivate alla data di cancellazione programmata
 * (30 giorni dopo la fine della prova). L'impresa demo condivisa è esclusa.
 */
class PurgeExpiredTenants extends Command
{
    protected $signature = 'tenants:purge';

    protected $description = 'Cancella le imprese arrivate alla data di cancellazione dei dati';

    public function handle(DeleteTenant $deleteTenant): int
    {
        $tenants = Tenant::query()
            ->where('is_demo', false)
            ->whereNotNull('scheduled_deletion_at')
            ->where('scheduled_deletion_at', '<=', now())
            ->get();

        foreach ($tenants as $tenant) {
            $deleteTenant->handle($tenant);
        }

        $this->info(trans_choice(':count impresa cancellata|:count imprese cancellate', $tenants->count(), ['count' => $tenants->count()]));

        return self::SUCCESS;
    }
}
