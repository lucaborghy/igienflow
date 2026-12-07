<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\InterventionStatus;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Intervento: una visita in una sede in una data. Quelli ricorrenti nascono dal generatore;
 * is_locked indica una modifica manuale che il generatore non deve toccare.
 * Gli extra (type = extra) si creano a mano e sono sempre bloccati.
 */
class Intervention extends Model
{
    use BelongsToTenant, HasUlids;

    public const TYPE_REGULAR = 'regular';

    public const TYPE_EXTRA = 'extra';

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

    public function isExtra(): bool
    {
        return $this->type === self::TYPE_EXTRA;
    }

    /** Pianificato o da verificare: si può ancora spostare, riassegnare o annullare. */
    public function isOpen(): bool
    {
        return in_array($this->status, [InterventionStatus::Planned, InterventionStatus::NeedsReview], true);
    }

    /** Spostato rispetto alla data calcolata dalla regola (per festività o a mano). */
    public function isMoved(): bool
    {
        return $this->original_date !== null && ! $this->planned_start->isSameDay($this->original_date);
    }

    /**
     * Un intervento ricorrente modificato a mano può tornare alla pianificazione automatica
     * solo se il generatore è in grado di ricrearlo: data calcolata non passata, regola e contratto attivi.
     */
    public function canReturnToSchedule(): bool
    {
        return ! $this->isExtra()
            && $this->is_locked
            && $this->status !== InterventionStatus::Done
            && $this->visit_rule_id !== null
            && $this->original_date !== null
            && $this->original_date->greaterThanOrEqualTo(today())
            && $this->planned_start->greaterThanOrEqualTo(today())
            && $this->visitRule?->is_active === true
            && $this->contract?->status === ContractStatus::Active;
    }

    /**
     * Chi va davvero: operatori assegnati più i membri attivi della squadra.
     *
     * @return Collection<int, Employee>
     */
    public function people(): Collection
    {
        return $this->assignees
            ->merge($this->team?->members ?? collect())
            ->filter(fn (Employee $employee) => $employee->is_active)
            ->unique('id')
            ->sortBy(fn (Employee $employee) => $employee->last_name.' '.$employee->first_name)
            ->values();
    }

    /**
     * Pianificato se c'è qualcuno che va, altrimenti da verificare. Non tocca annullati ed eseguiti.
     */
    public function refreshPlanningStatus(): void
    {
        if (! $this->isOpen()) {
            return;
        }

        $this->status = $this->team_id !== null || $this->assignees()->exists()
            ? InterventionStatus::Planned
            : InterventionStatus::NeedsReview;

        $this->save();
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

    /**
     * Conflitti di pianificazione: operatori assenti nell'orario dell'intervento e operatori
     * impegnati in due interventi sovrapposti. Gli annullati non contano.
     * Le relazioni assignees, team.members e site vanno caricate prima.
     *
     * @param  Collection<int, Intervention>  $interventions
     * @return array<string, list<string>> messaggi per ID dell'intervento
     */
    public static function conflictsFor(Collection $interventions): array
    {
        $active = $interventions->reject(fn (Intervention $intervention) => $intervention->status === InterventionStatus::Cancelled)->values();

        if ($active->isEmpty()) {
            return [];
        }

        $people = $active->mapWithKeys(fn (Intervention $intervention) => [$intervention->id => $intervention->people()]);
        $employeeIds = $people->flatten()->pluck('id')->unique()->values();

        if ($employeeIds->isEmpty()) {
            return [];
        }

        $from = $active->min('planned_start');
        $to = $active->map(fn (Intervention $intervention) => $intervention->plannedEnd())->max();

        $absences = EmployeeUnavailability::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get()
            ->groupBy('employee_id');

        $conflicts = [];

        foreach ($active as $intervention) {
            $start = $intervention->planned_start;
            $end = $intervention->plannedEnd();

            foreach ($people[$intervention->id] as $employee) {
                foreach ($absences[$employee->id] ?? [] as $absence) {
                    if ($absence->starts_at->lessThan($end) && $absence->ends_at->greaterThan($start)) {
                        $conflicts[$intervention->id][] = __(':name è assente (:reason).', [
                            'name' => $employee->fullName(),
                            'reason' => mb_strtolower($absence->reason->label()),
                        ]);
                    }
                }
            }
        }

        // Doppie assegnazioni: per ogni operatore, interventi che si sovrappongono nell'orario.
        $byEmployee = [];
        foreach ($active as $intervention) {
            foreach ($people[$intervention->id] as $employee) {
                $byEmployee[$employee->id][] = [$employee, $intervention];
            }
        }

        foreach ($byEmployee as $items) {
            usort($items, fn (array $a, array $b) => $a[1]->planned_start <=> $b[1]->planned_start);

            foreach ($items as $i => [$employee, $first]) {
                for ($j = $i + 1; $j < count($items) && $items[$j][1]->planned_start->lessThan($first->plannedEnd()); $j++) {
                    $second = $items[$j][1];
                    $conflicts[$first->id][] = __(':name è già impegnato alle :time in :site.', [
                        'name' => $employee->fullName(), 'time' => $second->planned_start->format('H:i'), 'site' => $second->site->name,
                    ]);
                    $conflicts[$second->id][] = __(':name è già impegnato alle :time in :site.', [
                        'name' => $employee->fullName(), 'time' => $first->planned_start->format('H:i'), 'site' => $first->site->name,
                    ]);
                }
            }
        }

        return array_map(fn (array $messages) => array_values(array_unique($messages)), $conflicts);
    }
}
