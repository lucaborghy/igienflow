<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Le regole exists/unique di Laravel NON usano i global scope.
 * Usare sempre queste al posto di Rule::exists() / Rule::unique() sulle tabelle di dominio.
 *
 *   'site_id' => ['required', TenantRule::exists('sites')],
 *   'number'  => ['required', TenantRule::unique('contracts', 'number')->ignore($contract)],
 */
class TenantRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)
            ->where('tenant_id', Tenant::current()->getKey());
    }

    public static function unique(string $table, string $column = 'NULL'): Unique
    {
        return Rule::unique($table, $column)
            ->where('tenant_id', Tenant::current()->getKey());
    }
}
