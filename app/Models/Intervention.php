<?php

namespace App\Models;

use App\Enums\InterventionStatus;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Intervento: una visita in una sede in una data. Quelli ricorrenti nascono dal generatore;
 * is_locked indica una modifica manuale che il generatore non deve toccare.
 */
class Intervention extends Model
{
    use BelongsToTenant, HasUlids;

    protected $guarded = ['id', 'tenant_id'];

    protected function casts(): array
    {
        return [
            'status' => InterventionStatus::class,
            'original_date' => 'date',
            'planned_start' => 'datetime',
            'planned_minutes' => 'integer',
            'holiday_adjusted' => 'boolean',
            'is_locked' => 'boolean',
            'extra_price' => 'decimal:2',
            'actual_start' => 'datetime',
            'actual_end' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function visitRule(): BelongsTo
    {
        return $this->belongsTo(VisitRule::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'intervention_assignees')->withPivot('tenant_id')->withTimestamps();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(InterventionTask::class)->orderBy('sort_order');
    }

    public function plannedEnd(): CarbonInterface
    {
        return $this->planned_start->copy()->addMinutes($this->planned_minutes);
    }

    /**
     * @param  list<string>  $employeeIds
     */
    public function syncAssignees(array $employeeIds): void
    {
        $this->assignees()->sync(collect($employeeIds)->mapWithKeys(fn (string $id) => [$id => ['tenant_id' => $this->tenant_id]])->all());
    }

    public function scopeBetweenDates(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): void
    {
        $query->where('planned_start', '>=', $from)->where('planned_start', '<', $to);
    }
}
