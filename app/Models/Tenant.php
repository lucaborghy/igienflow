<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Laravel\Cashier\Billable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Multitenancy\Models\Tenant as BaseTenant;

/**
 * Impresa (tenant). Estende il modello di spatie/laravel-multitenancy:
 * in config/multitenancy.php → 'tenant_model' => App\Models\Tenant::class.
 *
 * Usa la tabella `tenants` della migrazione 000001 (non quella "landlord" del pacchetto).
 */
#[Fillable(['name', 'vat_number', 'tax_code', 'email', 'phone',
    'address', 'city', 'postal_code', 'province', 'status', 'settings'])]
class Tenant extends BaseTenant
{
    // use Billable;
    use HasFactory;
    use HasUlids;

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'trial_ends_at' => 'datetime',
            'read_only_since' => 'datetime',
            'scheduled_deletion_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isReadOnly(): bool
    {
        return $this->status === 'read_only';
    }

    /** Impresa demo condivisa: account e inviti non modificabili, dati ripristinati ogni notte. */
    public function isDemo(): bool
    {
        return (bool) $this->is_demo;
    }

    /**
     * Giorni di prova rimasti, o null se l'impresa non è in prova.
     */
    public function trialDaysLeft(): ?int
    {
        if ($this->status !== 'trial' || $this->trial_ends_at === null) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInDays($this->trial_ends_at, false)));
    }

    /** Sedi con almeno un contratto attivo: la base del prezzo dell'abbonamento. */
    public function activeSitesCount(): int
    {
        return $this->execute(fn () => Site::whereHas(
            'contracts', fn ($q) => $q->where('status', 'active')
        )->count());
    }
}
