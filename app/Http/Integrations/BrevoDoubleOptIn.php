<?php

namespace App\Http\Integrations;

use DateTimeZone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Iscrizione di un contatto a una lista Brevo con doppio opt-in: Brevo invia l'email
 * di conferma e aggiunge il contatto alla lista solo dopo il clic.
 *
 * Gli attributi del contatto fanno da prova del consenso: modulo di provenienza (FONTE),
 * versione del testo mostrato, data e IP della richiesta.
 */
class BrevoDoubleOptIn
{
    private const ENDPOINT = 'https://api.brevo.com/v3/contacts/doubleOptinConfirmation';

    /**
     * @param  array{list_id: int, doi_template_id: int, redirect_url: string, source: string, consent_version: string, save_ip: bool}  $list
     */
    public function subscribe(string $email, array $list, ?string $ip): bool
    {
        $attributes = [
            'FONTE' => $list['source'],
            'CONSENSO_VERSIONE' => $list['consent_version'],
            'CONSENSO_DATA' => now()->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d H:i:s T'),
        ];

        if ($list['save_ip'] && $ip !== null) {
            $attributes['IP_ISCRIZIONE'] = $ip;
        }

        try {
            $response = Http::withHeaders(['api-key' => config('services.brevo.key')])
                ->acceptJson()
                ->timeout(10)
                ->post(self::ENDPOINT, [
                    'email' => $email,
                    'includeListIds' => [$list['list_id']],
                    'templateId' => $list['doi_template_id'],
                    'redirectionUrl' => $list['redirect_url'],
                    'attributes' => $attributes,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('Brevo ('.$list['source'].'): '.$exception->getMessage());

            return false;
        }

        if ($response->failed()) {
            Log::error('Brevo ('.$list['source'].'): HTTP '.$response->status().' '.$response->body());

            return false;
        }

        return true;
    }
}
