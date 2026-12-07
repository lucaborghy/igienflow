<?php

namespace App\Http\Requests;

use App\Enums\UnavailabilityReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Periodo di indisponibilità di un dipendente, a giorni interi. L'autorizzazione è nel controller.
 */
class UnavailabilityRequest extends FormRequest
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
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', Rule::enum(UnavailabilityReason::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function unavailabilityData(): array
    {
        return [
            'starts_at' => $this->date('starts_on')->startOfDay(),
            'ends_at' => $this->date('ends_on')->endOfDay(),
            'reason' => $this->enum('reason', UnavailabilityReason::class),
            'notes' => $this->input('notes'),
        ];
    }
}
