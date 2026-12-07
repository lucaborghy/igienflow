<?php

namespace App\Http\Requests;

use App\Models\VisitRule;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Regola di visita con scelta guidata della ricorrenza. L'autorizzazione è nel controller.
 */
class VisitRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'frequency' => ['required', Rule::in(['weekly', 'monthly'])],
            'days' => ['required_if:frequency,weekly', 'array'],
            'days.*' => [Rule::in(array_keys(VisitRule::WEEKDAYS))],
            'interval' => ['nullable', 'integer', 'between:1,8'],
            'month_day' => ['required_if:frequency,monthly', 'nullable', 'integer', Rule::in([...range(1, 28), -1])],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after:starts_on'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'between:15,720'],
            'default_team_id' => ['nullable', 'string', TenantRule::exists('teams')],
            'employees' => ['array'],
            'employees.*' => ['string', TenantRule::exists('employees')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'days.required_if' => __('Scegli almeno un giorno della settimana.'),
            'month_day.required_if' => __('Scegli il giorno del mese.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function ruleData(): array
    {
        return [
            'name' => $this->input('name'),
            'rrule' => VisitRule::buildRrule(
                $this->input('frequency'),
                $this->input('days', []),
                $this->integer('interval', 1),
                $this->filled('month_day') ? $this->integer('month_day') : null,
            ),
            'starts_on' => $this->input('starts_on'),
            'ends_on' => $this->input('ends_on'),
            'start_time' => $this->input('start_time'),
            'duration_minutes' => $this->integer('duration_minutes'),
            'is_active' => $this->boolean('is_active', true),
        ];
    }
}
