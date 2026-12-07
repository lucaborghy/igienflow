<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Regola di visita: quando si va nella sede. La ricorrenza è salvata come RRULE (RFC 5545),
 * ma l'interfaccia ne usa solo due forme guidate:
 * - settimanale: FREQ=WEEKLY;INTERVAL=n;BYDAY=MO,WE,FR
 * - mensile:     FREQ=MONTHLY;BYMONTHDAY=d   (d da 1 a 28, oppure -1 = ultimo giorno del mese)
 */
#[Fillable(['name', 'rrule', 'starts_on', 'ends_on', 'start_time', 'duration_minutes', 'is_active'])]
class VisitRule extends Model
{
    use BelongsToTenant, HasUlids;

    public const WEEKDAYS = ['MO' => 'lunedì', 'TU' => 'martedì', 'WE' => 'mercoledì', 'TH' => 'giovedì', 'FR' => 'venerdì', 'SA' => 'sabato', 'SU' => 'domenica'];

    public const WEEKDAYS_SHORT = ['MO' => 'Lun', 'TU' => 'Mar', 'WE' => 'Mer', 'TH' => 'Gio', 'FR' => 'Ven', 'SA' => 'Sab', 'SU' => 'Dom'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    public function defaultTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'default_team_id');
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'visit_rule_employees')->withPivot('tenant_id');
    }

    /**
     * Costruisce la RRULE dalle scelte guidate.
     *
     * @param  list<string>  $days  codici BYDAY, es. ['MO', 'WE']
     */
    public static function buildRrule(string $frequency, array $days = [], int $interval = 1, ?int $monthDay = null): string
    {
        if ($frequency === 'monthly') {
            return 'FREQ=MONTHLY;BYMONTHDAY='.$monthDay;
        }

        $ordered = array_values(array_intersect(array_keys(self::WEEKDAYS), $days));

        return 'FREQ=WEEKLY;INTERVAL='.max(1, $interval).';BYDAY='.implode(',', $ordered);
    }

    /**
     * Scompone la RRULE nelle scelte guidate, per precompilare il form.
     *
     * @return array{frequency: string, days: list<string>, interval: int, month_day: int|null}
     */
    public function recurrence(): array
    {
        parse_str(str_replace(';', '&', (string) $this->rrule), $parts);

        return [
            'frequency' => ($parts['FREQ'] ?? 'WEEKLY') === 'MONTHLY' ? 'monthly' : 'weekly',
            'days' => isset($parts['BYDAY']) && $parts['BYDAY'] !== '' ? explode(',', $parts['BYDAY']) : [],
            'interval' => (int) ($parts['INTERVAL'] ?? 1),
            'month_day' => isset($parts['BYMONTHDAY']) ? (int) $parts['BYMONTHDAY'] : null,
        ];
    }

    /**
     * Descrizione leggibile, es. "lunedì, mercoledì e venerdì, dalle 18:30 per 3 ore".
     */
    public function describe(): string
    {
        $recurrence = $this->recurrence();

        if ($recurrence['frequency'] === 'monthly') {
            $when = $recurrence['month_day'] === -1
                ? __('l\'ultimo giorno del mese')
                : __('il giorno :day di ogni mese', ['day' => $recurrence['month_day']]);
        } else {
            $names = collect($recurrence['days'])->map(fn (string $day) => self::WEEKDAYS[$day] ?? $day);
            $list = $names->count() > 1 ? $names->slice(0, -1)->implode(', ').' '.__('e').' '.$names->last() : $names->first();
            $when = $recurrence['interval'] > 1
                ? __('ogni :n settimane: :days', ['n' => $recurrence['interval'], 'days' => $list])
                : $list;
        }

        return __(':when, dalle :time per :duration', [
            'when' => $when,
            'time' => substr((string) $this->start_time, 0, 5),
            'duration' => self::formatDuration($this->duration_minutes),
        ]);
    }

    /**
     * Date delle visite tra due giorni inclusi, entro la validità della regola.
     * Gestisce solo le due forme guidate (settimanale con intervallo, mensile per giorno del mese).
     *
     * @return list<CarbonImmutable>
     */
    public function occurrencesBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $ruleStart = CarbonImmutable::parse($this->starts_on)->startOfDay();
        $from = $from->startOfDay()->max($ruleStart);
        $to = $to->startOfDay();

        if ($this->ends_on !== null) {
            $to = $to->min(CarbonImmutable::parse($this->ends_on)->startOfDay());
        }

        if ($from->greaterThan($to)) {
            return [];
        }

        $recurrence = $this->recurrence();
        $dates = [];

        if ($recurrence['frequency'] === 'monthly') {
            for ($month = $from->startOfMonth(); $month->lessThanOrEqualTo($to); $month = $month->addMonthNoOverflow()) {
                $date = $recurrence['month_day'] === -1
                    ? $month->endOfMonth()->startOfDay()
                    : $month->setDay(min((int) $recurrence['month_day'], $month->daysInMonth));

                if ($date->betweenIncluded($from, $to)) {
                    $dates[] = $date;
                }
            }

            return $dates;
        }

        // Settimanale: le settimane valide si contano dalla settimana in cui inizia la regola.
        $offsets = ['MO' => 0, 'TU' => 1, 'WE' => 2, 'TH' => 3, 'FR' => 4, 'SA' => 5, 'SU' => 6];
        $anchor = $ruleStart->startOfWeek(CarbonImmutable::MONDAY);
        $interval = max(1, (int) $recurrence['interval']);

        for ($week = $from->startOfWeek(CarbonImmutable::MONDAY); $week->lessThanOrEqualTo($to); $week = $week->addWeek()) {
            if (intdiv((int) round($anchor->diffInDays($week)), 7) % $interval !== 0) {
                continue;
            }

            foreach ($recurrence['days'] as $day) {
                $date = $week->addDays($offsets[$day] ?? 0);

                if ($date->betweenIncluded($from, $to)) {
                    $dates[] = $date;
                }
            }
        }

        usort($dates, fn (CarbonImmutable $a, CarbonImmutable $b) => $a <=> $b);

        return $dates;
    }

    public static function formatDuration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => __(':m min', ['m' => $rest]),
            $rest === 0 => trans_choice(':h ora|:h ore', $hours, ['h' => $hours]),
            default => __(':h h :m min', ['h' => $hours, 'm' => $rest]),
        };
    }

    /**
     * Assegna gli operatori predefiniti (pivot con tenant_id per la chiave esterna composta).
     *
     * @param  list<string>  $employeeIds
     */
    public function syncEmployees(array $employeeIds): void
    {
        $this->employees()->sync(collect($employeeIds)->mapWithKeys(fn (string $id) => [$id => ['tenant_id' => $this->tenant_id]])->all());
    }
}
