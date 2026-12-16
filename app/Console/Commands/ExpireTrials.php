<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Prove gratuite scadute → sola lettura, con la data di cancellazione dei dati.
 * Niente richiesta di pagamento: durante l'anteprima Igienflow non chiede pagamenti.
 */
class ExpireTrials extends Command
{
    protected $signature = 'tenants:expire-trials';

    protected $description = 'Mette in sola lettura le imprese con la prova gratuita scaduta';

    public function handle(): int
    {
        $tenants = Tenant::query()
            ->where('status', 'trial')
            ->where('is_demo', false)
            ->where('trial_ends_at', '<=', now())
            ->get();

        foreach ($tenants as $tenant) {
            $tenant->forceFill([
                'status' => 'read_only',
                'read_only_since' => now(),
                'scheduled_deletion_at' => now()->addDays((int) config('demo.retention_days')),
            ])->save();
        }

        $this->info(trans_choice(':count impresa in sola lettura|:count imprese in sola lettura', $tenants->count(), ['count' => $tenants->count()]));

        return self::SUCCESS;
    }
}
