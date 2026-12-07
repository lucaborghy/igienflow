<?php

namespace App\Console\Commands;

use App\Enums\ContractStatus;
use App\Jobs\GenerateContractInterventions;
use App\Models\Contract;
use App\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Comando notturno: per ogni impresa attiva o in prova rigenera gli interventi dei contratti attivi
 * sulle prossime settimane. Esegue i job subito (senza worker della coda): i volumi sono piccoli.
 */
class GenerateInterventions extends Command
{
    protected $signature = 'interventions:generate {--tenant= : ID di una sola impresa}';

    protected $description = 'Genera gli interventi ricorrenti delle prossime settimane per ogni impresa';

    public function handle(): int
    {
        $tenants = Tenant::query()
            ->whereIn('status', ['trial', 'active'])
            ->when($this->option('tenant'), fn ($query, $id) => $query->whereKey($id))
            ->get();

        foreach ($tenants as $tenant) {
            $count = $tenant->execute(function () {
                $ids = Contract::where('status', ContractStatus::Active->value)->pluck('id');
                $ids->each(fn (string $id) => GenerateContractInterventions::dispatchSync($id));

                return $ids->count();
            });

            $this->line(trans_choice(':company: :count contratto aggiornato|:company: :count contratti aggiornati', $count, ['company' => $tenant->name, 'count' => $count]));
        }

        return self::SUCCESS;
    }
}
