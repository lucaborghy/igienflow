<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtra ogni query per il tenant corrente di spatie/laravel-multitenancy.
 * Con un database unico il pacchetto NON filtra le query: lo fa questo scope.
 * Senza tenant corrente lancia un'eccezione: meglio un errore che i dati di tutti.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Tenant::checkCurrent()) {
            throw new MissingTenantException('Nessun tenant corrente per la query su '.$model->getTable().'.');
        }

        $builder->where($model->qualifyColumn('tenant_id'), Tenant::current()->getKey());
    }
}
