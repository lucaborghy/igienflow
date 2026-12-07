<?php

namespace App\Models;

use App\Enums\TaskFrequency;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Attività del contratto: cosa si fa, in quale ambiente (o nell'intera sede) e con che frequenza.
 */
#[Fillable([
    'area_id', 'activity_id', 'visit_rule_id', 'frequency', 'frequency_interval',
    'preferred_weekday', 'preferred_month', 'estimated_minutes', 'notes', 'sort_order',
])]
class ContractTask extends Model
{
    use BelongsToTenant, HasUlids;

    public const WEEKDAYS = [1 => 'lunedì', 2 => 'martedì', 3 => 'mercoledì', 4 => 'giovedì', 5 => 'venerdì', 6 => 'sabato', 7 => 'domenica'];

    protected function casts(): array
    {
        return [
            'frequency' => TaskFrequency::class,
            'frequency_interval' => 'integer',
            'preferred_weekday' => 'integer',
            'preferred_month' => 'integer',
            'estimated_minutes' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function visitRule(): BelongsTo
    {
        return $this->belongsTo(VisitRule::class);
    }

    /**
     * Frequenza leggibile, es. "Ogni 2 settimane, di venerdì".
     */
    public function frequencyLabel(): string
    {
        $label = $this->frequency === TaskFrequency::EveryNWeeks
            ? __('Ogni :n settimane', ['n' => $this->frequency_interval])
            : $this->frequency->label();

        if ($this->preferred_weekday && in_array($this->frequency, [TaskFrequency::Weekly, TaskFrequency::EveryNWeeks, TaskFrequency::Monthly], true)) {
            $label .= ', '.__('di :day', ['day' => self::WEEKDAYS[$this->preferred_weekday]]);
        }

        if ($this->preferred_month && in_array($this->frequency, [TaskFrequency::Quarterly, TaskFrequency::Yearly], true)) {
            $label .= ', '.__('a partire da :month', ['month' => Site::MONTHS[$this->preferred_month]]);
        }

        return $label;
    }
}
