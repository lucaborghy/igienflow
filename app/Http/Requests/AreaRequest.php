<?php

namespace App\Http\Requests;

use App\Enums\AreaType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ambiente di una sede. L'autorizzazione è nel controller.
 */
class AreaRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::enum(AreaType::class)],
            'floor' => ['nullable', 'string', 'max:20'],
            'square_meters' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function areaData(): array
    {
        return [...$this->validated(), 'sort_order' => $this->integer('sort_order')];
    }
}
