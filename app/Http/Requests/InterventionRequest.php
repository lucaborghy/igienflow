<?php

namespace App\Http\Requests;

use App\Models\Contract;
use App\Tenancy\TenantRule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Modifica manuale di un intervento (data, ora, durata, chi va, note) e creazione di un extra
 * (in più: sede, contratto facoltativo, prezzo e attività). L'autorizzazione è nel controller.
 */
class InterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Importo all'italiana: "1.250,50" → "1250.50".
        if ($this->filled('extra_price') && str_contains((string) $this->input('extra_price'), ',')) {
            $this->merge(['extra_price' => str_replace(['.', ','], ['', '.'], (string) $this->input('extra_price'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'planned_minutes' => ['required', 'integer', 'between:15,720'],
            'team_id' => ['nullable', 'string', TenantRule::exists('teams')],
            'employees' => ['array'],
            'employees.*' => ['string', TenantRule::exists('employees')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->isCreating()) {
            $rules += [
                'site_id' => ['required', 'string', TenantRule::exists('sites')],
                'contract_id' => ['nullable', 'string', TenantRule::exists('contracts')],
                'extra_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
                'activities' => ['nullable', 'string', 'max:2000'],
            ];
        }

        return $rules;
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->isCreating() || $validator->errors()->isNotEmpty() || ! $this->filled('contract_id')) {
                    return;
                }

                if (Contract::whereKey($this->input('contract_id'))->value('site_id') !== $this->input('site_id')) {
                    $validator->errors()->add('contract_id', __('Il contratto scelto non riguarda questa sede.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'date' => __('data'),
            'start_time' => __('ora di inizio'),
            'planned_minutes' => __('durata'),
            'site_id' => __('sede'),
            'extra_price' => __('prezzo'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function planningData(): array
    {
        return [
            'planned_start' => CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('date').' '.$this->input('start_time')),
            'planned_minutes' => $this->integer('planned_minutes'),
            'team_id' => $this->input('team_id') ?: null,
            'notes' => $this->input('notes'),
        ];
    }

    /**
     * @return list<string>
     */
    public function employeeIds(): array
    {
        return array_values(array_unique(array_map('strval', $this->input('employees', []))));
    }

    /**
     * Attività dell'extra, una per riga.
     *
     * @return list<string>
     */
    public function activityNames(): array
    {
        return collect(preg_split('/\R/', (string) $this->input('activities')))
            ->map(fn (string $line) => mb_substr(trim($line), 0, 255))
            ->filter()
            ->values()
            ->all();
    }

    private function isCreating(): bool
    {
        return $this->route('intervention') === null;
    }
}
