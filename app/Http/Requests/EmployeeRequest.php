<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Anagrafica di un dipendente. L'autorizzazione è nel controller.
 */
class EmployeeRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'weekly_hours' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'hired_on' => ['nullable', 'date'],
            'left_on' => ['nullable', 'date', Rule::when($this->filled('hired_on'), 'after_or_equal:hired_on')],
        ];
    }

    /**
     * Un dipendente con data di cessazione passata non è più attivo.
     *
     * @return array<string, mixed>
     */
    public function employeeData(): array
    {
        $data = $this->validated();
        $data['is_active'] = $this->boolean('is_active') && ! ($this->filled('left_on') && $this->date('left_on')->isPast());

        return $data;
    }
}
