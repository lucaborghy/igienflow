<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Da usare su ogni modello di dominio con colonna tenant_id.
 * - aggiunge TenantScope (filtro sul tenant corrente del pacchetto);
 * - compila tenant_id alla creazione;
 * - impedisce di creare record per un altro tenant o di spostarli.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            if (! Tenant::checkCurrent()) {
                throw new MissingTenantException('Nessun tenant corrente: impossibile creare '.$model->getTable().'.');
            }

            $currentId = Tenant::current()->getKey();

            if (empty($model->tenant_id)) {
                $model->tenant_id = $currentId;
            } elseif ($model->tenant_id !== $currentId) {
                throw new MissingTenantException('Tentativo di creare un record per un altro tenant.');
            }
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('tenant_id')) {
                throw new MissingTenantException('Il tenant di un record non può essere cambiato.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
