<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Tenancy\DeleteTenant;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

/**
 * Riporta l'impresa demo condivisa allo stato iniziale: cancella i suoi dati e la ricrea con il DemoSeeder.
 * Gira ogni notte solo con DEMO_MODE attivo.
 */
class ResetDemo extends Command
{
    protected $signature = 'demo:reset {--force : Esegue anche se DEMO_MODE non è attivo}';

    protected $description = "Ripristina l'impresa demo condivisa";

    public function handle(DeleteTenant $deleteTenant): int
    {
        if (! config('demo.enabled') && ! $this->option('force')) {
            $this->warn('DEMO_MODE non è attivo: nessuna modifica.');

            return self::SUCCESS;
        }

        Tenant::where('is_demo', true)->get()->each(fn (Tenant $tenant) => $deleteTenant->handle($tenant));

        $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        $this->info('Impresa demo ripristinata.');

        return self::SUCCESS;
    }
}
