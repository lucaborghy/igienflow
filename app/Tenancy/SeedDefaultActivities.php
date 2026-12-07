<?php

namespace App\Tenancy;

use App\Models\Activity;

/**
 * Crea il catalogo attività di base per il tenant corrente.
 * Va eseguita dentro $tenant->execute() (BelongsToTenant compila tenant_id).
 */
class SeedDefaultActivities
{
    /**
     * @var list<array{name: string, unit: string|null}>
     */
    public const DEFAULTS = [
        ['name' => 'Spolveratura superfici', 'unit' => 'sqm'],
        ['name' => 'Lavaggio pavimenti', 'unit' => 'sqm'],
        ['name' => 'Aspirazione pavimenti e moquette', 'unit' => 'sqm'],
        ['name' => 'Sanificazione bagni', 'unit' => 'piece'],
        ['name' => 'Pulizia vetri', 'unit' => 'sqm'],
        ['name' => 'Svuotamento cestini', 'unit' => 'piece'],
        ['name' => 'Pulizia scale', 'unit' => null],
        ['name' => 'Pulizia cucina e area break', 'unit' => null],
    ];

    public function handle(): void
    {
        foreach (self::DEFAULTS as $activity) {
            Activity::firstOrCreate(
                ['name' => $activity['name']],
                ['unit' => $activity['unit'], 'is_active' => true],
            );
        }
    }
}
