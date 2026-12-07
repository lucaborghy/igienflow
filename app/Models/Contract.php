<?php

namespace App\Models;

use App\Enums\BillingMode;
use App\Enums\ContractStatus;
use App\Enums\HolidayPolicy;
use App\Jobs\GenerateContractInterventions;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Contratto di pulizia di una sede. Il versionamento (version, previous_contract_id, effective_from)
 * è previsto nel database ma verrà attivato dopo il generatore degli interventi: per ora version = 1.
 */
#[Fillable([
    'number', 'billing_mode', 'monthly_fee', 'hourly_rate', 'visit_price',
    'starts_on', 'ends_on', 'auto_renew', 'notice_days', 'holiday_policy', 'notes',
])]
class Contract extends Model
{
    use BelongsToTenant, HasFactory, HasUlids;

    protected function casts(): array
    {
        return [
            'status' => ContractStatus::class,
            'billing_mode' => BillingMode::class,
            'holiday_policy' => HolidayPolicy::class,
            'monthly_fee' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'visit_price' => 'decimal:2',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'effective_from' => 'date',
            'auto_renew' => 'boolean',
            'activated_at' => 'datetime',
            'version' => 'integer',
            'notice_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Contract $contract) {
            $contract->status ??= ContractStatus::Draft;
            $contract->version ??= 1;
            $contract->effective_from ??= $contract->starts_on;
        });
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function visitRules(): HasMany
    {
        return $this->hasMany(VisitRule::class)->orderBy('start_time');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ContractTask::class)->orderBy('sort_order');
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class)->orderBy('planned_start');
    }

    /**
     * Rigenera subito gli interventi futuri (o li rimuove se il contratto non è attivo).
     */
    public function regenerateInterventions(): void
    {
        GenerateContractInterventions::dispatchSync($this->getKey());
    }

    public function isEditable(): bool
    {
        return $this->status !== ContractStatus::Terminated;
    }

    /**
     * Prossimo numero libero dell'impresa corrente per l'anno indicato, es. "2026/004".
     */
    public static function nextNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = "{$year}/";

        $last = static::where('number', 'like', $prefix.'%')
            ->pluck('number')
            ->map(fn (string $number) => (int) substr($number, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Riassunto delle condizioni economiche, es. "€ 450,00/mese + € 18,00/ora".
     */
    public function priceSummary(): string
    {
        $money = fn ($value) => '€ '.number_format((float) $value, 2, ',', '.');

        return collect([
            $this->monthly_fee !== null ? $money($this->monthly_fee).'/'.__('mese') : null,
            $this->hourly_rate !== null ? $money($this->hourly_rate).'/'.__('ora') : null,
            $this->visit_price !== null ? $money($this->visit_price).'/'.__('intervento') : null,
        ])->filter()->implode(' + ') ?: '—';
    }

    public function scopeWithStatus(Builder $query, ContractStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * Cerca per numero, nome della sede o del cliente.
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->where('number', 'like', "%{$term}%")
                ->orWhereHas('site', fn (Builder $site) => $site
                    ->where('name', 'like', "%{$term}%")
                    ->orWhereHas('client', fn (Builder $client) => $client->where('name', 'like', "%{$term}%")));
        });
    }
}
