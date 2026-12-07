<?php

namespace App\Http\Requests;

use App\Enums\ClientType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dati anagrafici e di fatturazione di un cliente. L'autorizzazione è nel controller.
 */
class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'vat_number' => $this->filled('vat_number') ? preg_replace('/\s+/', '', (string) $this->input('vat_number')) : null,
            'tax_code' => $this->filled('tax_code') ? strtoupper(preg_replace('/\s+/', '', (string) $this->input('tax_code'))) : null,
            'sdi_code' => $this->filled('sdi_code') ? strtoupper(trim((string) $this->input('sdi_code'))) : null,
            'billing_province' => $this->filled('billing_province') ? strtoupper(trim((string) $this->input('billing_province'))) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ClientType::class)],
            'name' => ['required', 'string', 'max:255'],
            'vat_number' => ['nullable', 'regex:/^\d{11}$/'],
            'tax_code' => ['nullable', 'regex:/^([A-Z0-9]{16}|\d{11})$/'],
            'sdi_code' => ['nullable', 'regex:/^[A-Z0-9]{7}$/'],
            'pec' => ['nullable', 'email', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'billing_address' => ['nullable', 'string', 'max:255'],
            'billing_city' => ['nullable', 'string', 'max:255'],
            'billing_postal_code' => ['nullable', 'regex:/^\d{5}$/'],
            'billing_province' => ['nullable', 'regex:/^[A-Z]{2}$/'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vat_number.regex' => __('La partita IVA deve contenere 11 cifre.'),
            'tax_code.regex' => __('Il codice fiscale deve avere 16 caratteri (persona) o 11 cifre (ente).'),
            'sdi_code.regex' => __('Il codice destinatario SDI ha 7 caratteri.'),
            'billing_postal_code.regex' => __('Il CAP deve contenere 5 cifre.'),
            'billing_province.regex' => __('Indica la sigla della provincia, es. ME.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function clientData(): array
    {
        return [...$this->validated(), 'is_active' => $this->boolean('is_active')];
    }
}
