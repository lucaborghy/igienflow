<?php

namespace App\Http\Requests;

use App\Enums\TaskFrequency;
use App\Models\Contract;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Attività di un contratto. Ambiente e regola di visita devono appartenere allo stesso contratto/sede.
 */
class ContractTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function contract(): Contract
    {
        return $this->route('contract') ?? $this->route('task')->contract;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $contract = $this->contract();

        return [
            'area_id' => ['nullable', 'string', TenantRule::exists('areas')->where('site_id', $contract->site_id)],
            'activity_id' => ['required', 'string', TenantRule::exists('activities')->where('is_active', true)],
            'visit_rule_id' => ['nullable', 'string', TenantRule::exists('visit_rules')->where('contract_id', $contract->getKey())],
            'frequency' => ['required', Rule::enum(TaskFrequency::class)],
            'frequency_interval' => ['required_if:frequency,every_n_weeks', 'nullable', 'integer', 'between:2,12'],
            'preferred_weekday' => ['nullable', 'integer', 'between:1,7'],
            'preferred_month' => ['nullable', 'integer', 'between:1,12'],
            'estimated_minutes' => ['nullable', 'integer', 'between:1,600'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'area_id.exists' => __('Scegli un ambiente di questa sede.'),
            'activity_id.exists' => __('Scegli un\'attività attiva del catalogo.'),
            'frequency_interval.required_if' => __('Indica ogni quante settimane.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function taskData(): array
    {
        $data = $this->validated();
        $data['frequency_interval'] = $data['frequency'] === 'every_n_weeks' ? (int) $data['frequency_interval'] : 1;

        return $data;
    }
}
