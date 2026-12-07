<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Squadra con i suoi membri e il capo squadra. L'autorizzazione è nel controller.
 */
class TeamRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', TenantRule::unique('teams', 'name')->ignore($this->route('team'))],
            'color' => ['required', Rule::in(Team::COLORS)],
            'members' => ['array'],
            'members.*' => ['string', TenantRule::exists('employees')],
            'leader_id' => ['nullable', 'string', 'in_array:members.*'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'leader_id.in_array' => __('Il capo squadra deve essere uno dei membri.'),
        ];
    }
}
