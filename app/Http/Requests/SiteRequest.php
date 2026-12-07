<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Sede di un cliente. Il santo patrono arriva come mese + giorno e si salva come "MM-DD".
 * L'autorizzazione è nel controller.
 */
class SiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'province' => $this->filled('province') ? strtoupper(trim((string) $this->input('province'))) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'regex:/^\d{5}$/'],
            'province' => ['nullable', 'regex:/^[A-Z]{2}$/'],
            'patron_month' => ['nullable', 'integer', 'between:1,12', 'required_with:patron_day_number'],
            'patron_day_number' => ['nullable', 'integer', 'between:1,31', 'required_with:patron_month'],
            'access_notes' => ['nullable', 'string', 'max:5000'],
            'keys_notes' => ['nullable', 'string', 'max:5000'],
            'access_from' => ['nullable', 'date_format:H:i'],
            'access_to' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'postal_code.regex' => __('Il CAP deve contenere 5 cifre.'),
            'province.regex' => __('Indica la sigla della provincia, es. ME.'),
            'patron_month.required_with' => __('Indica anche il mese del santo patrono.'),
            'patron_day_number.required_with' => __('Indica anche il giorno del santo patrono.'),
        ];
    }

    /**
     * Dati pronti per il modello Site.
     *
     * @return array<string, mixed>
     */
    public function siteData(): array
    {
        $data = collect($this->validated())->except(['patron_month', 'patron_day_number'])->all();

        $data['patron_day'] = $this->filled('patron_month') && $this->filled('patron_day_number')
            ? sprintf('%02d-%02d', $this->integer('patron_month'), $this->integer('patron_day_number'))
            : null;

        $data['status'] = $this->boolean('is_archived') ? 'archived' : 'active';

        return $data;
    }
}
