<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Cancella definitivamente un'impresa con tutti i suoi dati.
 *
 * Le tabelle si svuotano dalla più dipendente alla meno dipendente: le chiavi esterne composte
 * (tenant_id, x_id) sono RESTRICT e la sola cancellazione a cascata dall'impresa fallirebbe.
 * Un test verifica che dopo la cancellazione nessuna tabella con tenant_id conservi righe dell'impresa:
 * una tabella nuova va aggiunta a TABLES.
 */
class DeleteTenant
{
    /** In ordine di cancellazione. */
    public const TABLES = [
        'intervention_tasks',
        'intervention_assignees',
        'interventions',
        'contract_tasks',
        'visit_rule_employees',
        'visit_rules',
        'contracts',
        'site_closures',
        'areas',
        'sites',
        'client_contacts',
        'clients',
        'team_members',
        'employee_unavailabilities',
        'invitations',
        'employees',
        'teams',
        'activities',
    ];

    public function handle(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant) {
            foreach (self::TABLES as $table) {
                DB::table($table)->where('tenant_id', $tenant->id)->delete();
            }

            $users = DB::table('users')->where('tenant_id', $tenant->id);
            DB::table('sessions')->whereIn('user_id', (clone $users)->select('id'))->delete();
            DB::table('password_reset_tokens')->whereIn('email', (clone $users)->select('email'))->delete();
            $users->delete();

            DB::table('tenants')->where('id', $tenant->id)->delete();
        });

        if (Tenant::current()?->is($tenant)) {
            Tenant::forgetCurrent();
        }
    }
}
