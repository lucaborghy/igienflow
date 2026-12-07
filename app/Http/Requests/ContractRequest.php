<?php

namespace App\Http\Requests;

use App\Enums\BillingMode;
use App\Enums\HolidayPolicy;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dati e condizioni economiche di un contratto. L'autorizzazione è nel controller.
 */
class ContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Accetta importi scritti all'italiana: "1.250,50" → "1250.50".
        foreach (['monthly_fee', 'hourly_rate', 'visit_price'] as $field) {
            if ($this->filled($field)) {
                $value = (string) $this->input($field);
                if (str_contains($value, ',')) {
                    $value = str_replace(['.', ','], ['', '.'], $value);
                }
                $this->merge([$field => $value]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $contract = $this->route('contract');
        $mode = $this->input('billing_mode');

        return [
            // La sede si sceglie solo alla creazione.
            'site_id' => [Rule::requiredIf($contract === null), Rule::prohibitedIf($contract !== null), 'string', TenantRule::exists('sites')->where('status', 'active')],
            'number' => ['required', 'string', 'max:30', TenantRule::unique('contracts', 'number')->ignore($contract)],
            'billing_mode' => ['required', Rule::enum(BillingMode::class)],
            'monthly_fee' => [Rule::requiredIf(in_array($mode, ['fixed', 'mixed'], true)), 'nullable', 'numeric', 'min:0', 'max:9999999'],
            'hourly_rate' => [Rule::requiredIf($mode === 'hourly'), 'nullable', 'numeric', 'min:0', 'max:99999'],
            'visit_price' => [Rule::requiredIf($mode === 'per_visit'), 'nullable', 'numeric', 'min:0', 'max:99999'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after:starts_on'],
            'notice_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'holiday_policy' => ['required', Rule::enum(HolidayPolicy::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'site_id.exists' => __('Scegli una sede attiva tra quelle dei tuoi clienti.'),
            'monthly_fee.required' => __('Indica il canone mensile.'),
            'hourly_rate.required' => __('Indica la tariffa oraria.'),
            'visit_price.required' => __('Indica il prezzo a intervento.'),
            'number.unique' => __('Esiste già un contratto con questo numero.'),
        ];
    }

    /**
     * Dati per il modello. Per il canone + extra serve almeno una tariffa extra (oraria o a intervento).
     *
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        $data = collect($this->validated())->except('site_id')->all();
        $data['auto_renew'] = $this->boolean('auto_renew');

        // Gli importi che non riguardano la modalità scelta vengono svuotati.
        $keep = match ($data['billing_mode']) {
            'fixed' => ['monthly_fee'],
            'hourly' => ['hourly_rate'],
            'per_visit' => ['visit_price'],
            default => ['monthly_fee', 'hourly_rate', 'visit_price'],
        };
        foreach (['monthly_fee', 'hourly_rate', 'visit_price'] as $field) {
            if (! in_array($field, $keep, true)) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    public function after(): array
    {
        return [
            function ($validator) {
                if ($this->input('billing_mode') === 'mixed' && ! $this->filled('hourly_rate') && ! $this->filled('visit_price')) {
                    $validator->errors()->add('hourly_rate', __('Con canone + extra indica la tariffa oraria o il prezzo a intervento per gli extra.'));
                }
            },
        ];
    }
}
