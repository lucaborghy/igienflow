<?php

namespace App\Jobs;

use App\Enums\ContractStatus;
use App\Enums\HolidayPolicy;
use App\Enums\InterventionStatus;
use App\Enums\TaskFrequency;
use App\Models\Contract;
use App\Models\ContractTask;
use App\Models\Holiday;
use App\Models\Intervention;
use App\Models\VisitRule;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Genera gli interventi di un contratto da oggi alle prossime HORIZON_WEEKS settimane.
 *
 * - Ricostruisce gli interventi futuri NON bloccati; quelli bloccati (modificati a mano) e quelli passati non si toccano.
 * - Idempotente: rilanciarlo produce lo stesso risultato (indice unico visit_rule_id + original_date).
 * - Contratto non attivo: elimina gli interventi futuri non bloccati e si ferma.
 *
 * Tenant-aware (queues_are_tenant_aware_by_default): va accodato o eseguito con il tenant corrente.
 */
class GenerateContractInterventions implements ShouldQueue
{
    use Queueable;

    public const HORIZON_WEEKS = 8;

    /** Giorni entro cui cercare un giorno lavorativo per anticipare o posticipare. */
    public const MAX_SHIFT_DAYS = 3;

    public function __construct(public string $contractId) {}

    public function handle(): void
    {
        $contract = Contract::with(['site.closures', 'visitRules.employees', 'tasks.area', 'tasks.activity'])->find($this->contractId);

        if ($contract === null) {
            return;
        }

        $today = CarbonImmutable::today();

        DB::transaction(function () use ($contract, $today) {
            $this->deleteFutureUnlocked($contract, $today);

            if ($contract->status !== ContractStatus::Active) {
                return;
            }

            $from = $today->max(CarbonImmutable::parse($contract->starts_on));
            $to = $today->addWeeks(self::HORIZON_WEEKS);

            if ($contract->ends_on !== null) {
                $to = $to->min(CarbonImmutable::parse($contract->ends_on));
            }

            if ($from->greaterThan($to)) {
                return;
            }

            // Le attività periodiche si scelgono su periodi interi (settimana, mese, anno): la finestra di calcolo
            // parte da inizio anno e arriva a fine settimana/mese, così una mensile non viene ripetuta nella parte
            // di mese già generata e una settimanale non finisce sul giorno sbagliato a fine orizzonte.
            $windowStart = $from->startOfYear()->max(CarbonImmutable::parse($contract->starts_on));
            $windowEnd = $to->endOfWeek(CarbonImmutable::SUNDAY)->max($to->endOfMonth())->startOfDay();

            if ($contract->ends_on !== null) {
                $windowEnd = $windowEnd->min(CarbonImmutable::parse($contract->ends_on));
            }

            $closed = $this->closedDays($contract, $windowStart->subDays(self::MAX_SHIFT_DAYS), $windowEnd->addDays(self::MAX_SHIFT_DAYS));

            foreach ($contract->visitRules->where('is_active', true) as $rule) {
                $this->generateForRule($contract, $rule, $windowStart, $windowEnd, $from, $to, $closed);
            }
        });
    }

    private function deleteFutureUnlocked(Contract $contract, CarbonImmutable $today): void
    {
        $contract->interventions()
            ->where('planned_start', '>=', $today)
            ->where('is_locked', false)
            ->whereIn('status', [InterventionStatus::Planned->value, InterventionStatus::NeedsReview->value])
            ->delete();
    }

    /**
     * Giorni in cui la sede è chiusa: festività nazionali, santo patrono, chiusure della sede.
     *
     * @return array<string, true>
     */
    private function closedDays(Contract $contract, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $closed = Holiday::datesBetween($from, $to);
        $site = $contract->site;

        if ($site->patron_day !== null) {
            foreach (range($from->year, $to->year) as $year) {
                $closed["{$year}-{$site->patron_day}"] = true;
            }
        }

        foreach ($site->closures as $closure) {
            for ($day = CarbonImmutable::parse($closure->starts_on); $day->lessThanOrEqualTo(CarbonImmutable::parse($closure->ends_on)); $day = $day->addDay()) {
                $closed[$day->toDateString()] = true;
            }
        }

        return $closed;
    }

    /**
     * @param  array<string, true>  $closed
     */
    private function generateForRule(Contract $contract, VisitRule $rule, CarbonImmutable $windowStart, CarbonImmutable $windowEnd, CarbonImmutable $from, CarbonImmutable $to, array $closed): void
    {
        // Dopo la pulizia restano solo interventi da non toccare: passati, bloccati, annullati o eseguiti.
        $locked = Intervention::where('visit_rule_id', $rule->getKey())
            ->pluck('original_date')
            ->mapWithKeys(fn ($date) => [CarbonImmutable::parse($date)->toDateString() => true])
            ->all();

        // 1. Visite effettive (dopo la regola festivi) su tutta la finestra.
        $visits = [];
        $taken = [];
        foreach ($rule->occurrencesBetween($windowStart, $windowEnd) as $date) {
            $visit = $this->applyHolidayPolicy($contract->holiday_policy, $date, $closed, $taken);

            if ($visit !== null) {
                $visits[] = $visit;
                $taken[$visit['date']->toDateString()] = true;
            }
        }

        // 2. Attività dovute in ogni visita.
        $tasks = $contract->tasks->filter(fn (ContractTask $task) => $task->visit_rule_id === null || $task->visit_rule_id === $rule->getKey());
        $tasksByVisit = $this->assignTasks($contract, $tasks, $visits);

        // 3. Creazione degli interventi futuri non già presenti (bloccati o passati).
        foreach ($visits as $index => $visit) {
            if ($visit['original']->lessThan($from) || $visit['original']->greaterThan($to) || $visit['date']->lessThan($from) || isset($locked[$visit['original']->toDateString()])) {
                continue;
            }

            $employeeIds = $rule->employees->modelKeys();

            $intervention = new Intervention([
                'site_id' => $contract->site_id,
                'contract_id' => $contract->getKey(),
                'visit_rule_id' => $rule->getKey(),
                'type' => 'regular',
                'status' => $visit['review'] || ($rule->default_team_id === null && $employeeIds === [])
                    ? InterventionStatus::NeedsReview
                    : InterventionStatus::Planned,
                'original_date' => $visit['original']->toDateString(),
                'planned_start' => $visit['date']->setTimeFromTimeString((string) $rule->start_time),
                'planned_minutes' => $rule->duration_minutes,
                'holiday_adjusted' => ! $visit['date']->equalTo($visit['original']),
                'is_locked' => false,
                'team_id' => $rule->default_team_id,
            ]);
            $intervention->save();
            $intervention->syncAssignees($employeeIds);

            foreach ($tasksByVisit[$index] ?? [] as $order => $task) {
                $intervention->tasks()->create([
                    'contract_task_id' => $task->getKey(),
                    'area_name' => $task->area?->name,
                    'activity_name' => $task->activity->name,
                    'estimated_minutes' => $task->estimated_minutes,
                    'sort_order' => $order,
                ]);
            }
        }
    }

    /**
     * Applica la regola festivi. Restituisce null se la visita salta.
     *
     * @param  array<string, true>  $closed
     * @param  array<string, true>  $taken  giorni già occupati da un'altra visita della stessa regola
     * @return array{date: CarbonImmutable, original: CarbonImmutable, review: bool}|null
     */
    private function applyHolidayPolicy(HolidayPolicy $policy, CarbonImmutable $date, array $closed, array $taken): ?array
    {
        if (! isset($closed[$date->toDateString()]) || $policy === HolidayPolicy::Work) {
            return ['date' => $date, 'original' => $date, 'review' => false];
        }

        if ($policy === HolidayPolicy::Skip) {
            return null;
        }

        $step = $policy === HolidayPolicy::Anticipate ? -1 : 1;

        for ($i = 1; $i <= self::MAX_SHIFT_DAYS; $i++) {
            $candidate = $date->addDays($step * $i);
            $key = $candidate->toDateString();

            if (! $candidate->isSunday() && ! isset($closed[$key]) && ! isset($taken[$key])) {
                return ['date' => $candidate, 'original' => $date, 'review' => false];
            }
        }

        // Nessun giorno utile vicino: resta nella data originale, da verificare in ufficio.
        return ['date' => $date, 'original' => $date, 'review' => true];
    }

    /**
     * Per ogni attività sceglie in quali visite è dovuta.
     *
     * @param  Collection<int, ContractTask>  $tasks
     * @param  list<array{date: CarbonImmutable, original: CarbonImmutable, review: bool}>  $visits
     * @return array<int, list<ContractTask>> indice della visita => attività
     */
    private function assignTasks(Contract $contract, Collection $tasks, array $visits): array
    {
        $result = [];
        $contractStart = CarbonImmutable::parse($contract->starts_on);

        foreach ($tasks->sortBy('sort_order') as $task) {
            $groups = [];

            foreach ($visits as $index => $visit) {
                $date = $visit['date'];

                $key = match ($task->frequency) {
                    TaskFrequency::EveryVisit => 'v'.$index,
                    TaskFrequency::Weekly => $date->format('o-W'),
                    TaskFrequency::EveryNWeeks => $this->isDueWeek($date, $contractStart, $task->frequency_interval) ? $date->format('o-W') : null,
                    TaskFrequency::Monthly => $date->format('Y-m'),
                    TaskFrequency::Quarterly => $this->isDueMonth($date, $task->preferred_month ?? $contractStart->month, 3) ? $date->format('Y-m') : null,
                    TaskFrequency::Yearly => $this->isDueMonth($date, $task->preferred_month ?? $contractStart->month, 12) ? $date->format('Y-m') : null,
                };

                if ($key !== null) {
                    $groups[$key][] = $index;
                }
            }

            foreach ($groups as $indexes) {
                $result[$this->pickVisit($indexes, $visits, $task)][] = $task;
            }
        }

        return $result;
    }

    private function isDueWeek(CarbonImmutable $date, CarbonImmutable $contractStart, int $interval): bool
    {
        $weeks = intdiv((int) round($contractStart->startOfWeek(CarbonImmutable::MONDAY)->diffInDays($date->startOfWeek(CarbonImmutable::MONDAY))), 7);

        return $weeks % max(2, $interval) === 0;
    }

    private function isDueMonth(CarbonImmutable $date, int $startMonth, int $every): bool
    {
        return (($date->month - $startMonth) % $every + $every) % $every === 0;
    }

    /**
     * Nel gruppo (settimana o mese) sceglie la visita nel giorno preferito, altrimenti la prima.
     *
     * @param  list<int>  $indexes
     * @param  list<array{date: CarbonImmutable}>  $visits
     */
    private function pickVisit(array $indexes, array $visits, ContractTask $task): int
    {
        if ($task->preferred_weekday !== null) {
            foreach ($indexes as $index) {
                if ($visits[$index]['date']->dayOfWeekIso === $task->preferred_weekday) {
                    return $index;
                }
            }
        }

        return $indexes[0];
    }
}
