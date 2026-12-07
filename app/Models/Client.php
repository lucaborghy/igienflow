<?php

namespace App\Models;

use App\Enums\ClientType;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'type', 'name', 'vat_number', 'tax_code', 'sdi_code', 'pec', 'email', 'phone',
    'billing_address', 'billing_city', 'billing_postal_code', 'billing_province', 'notes', 'is_active',
])]
class Client extends Model
{
    use BelongsToTenant, HasFactory, HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => ClientType::class,
            'is_active' => 'boolean',
        ];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class)->orderByDesc('is_primary')->orderBy('name');
    }

    public function primaryContact(): HasOne
    {
        return $this->hasOne(ClientContact::class)->where('is_primary', true);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class)->orderBy('name');
    }

    /**
     * Cerca per ragione sociale, P.IVA, codice fiscale o email.
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('vat_number', 'like', "%{$term}%")
                ->orWhere('tax_code', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }
}
