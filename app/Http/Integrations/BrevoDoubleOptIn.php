<?php

namespace App\Http\Integrations;

use App\Enums\BrevoSubscription;
use DateTimeZone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Iscrizione di un contatto a una lista Brevo.
 *
 * - Contatto nuovo: doppio opt-in, Brevo invia l'email di conferma e aggiunge il contatto
 *   alla lista solo dopo il clic.
 * - Contatto già presente su Brevo (per esempio iscritto a un'altra lista) e non disiscritto:
 *   Brevo non rimanda la conferma, quindi lo aggiungiamo subito alla lista.
 *
 * In entrambi i casi gli attributi del contatto fanno da prova del consenso: modulo di
 * provenienza (FONTE), versione del testo mostrato, data e IP della richiesta.
 */
class BrevoDoubleOptIn
{
    private const BASE_URL = 'https://api.brevo.com/v3/contacts';

    /**
     * @param  array{list_id: int, doi_template_id: int, redirect_url: string, source: string, consent_version: string, save_ip: bool}  $list
     */
    public function subscribe(string $email, array $list, ?string $ip): BrevoSubscription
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
            if ($this->isSubscribedContact($email)) {
                $response = $this->client()->put(self::BASE_URL.'/'.rawurlencode($email), [
                    'listIds' => [$list['list_id']],
                    'attributes' => $attributes,
                ]);

                return $this->outcome($response, $list['source'], BrevoSubscription::AddedExisting);
            }

            $response = $this->client()->post(self::BASE_URL.'/doubleOptinConfirmation', [
                'email' => $email,
                'includeListIds' => [$list['list_id']],
                'templateId' => $list['doi_template_id'],
                'redirectionUrl' => $list['redirect_url'],
                'attributes' => $attributes,
            ]);

            return $this->outcome($response, $list['source'], BrevoSubscription::ConfirmationSent);
        } catch (ConnectionException $exception) {
            Log::error('Brevo ('.$list['source'].'): '.$exception->getMessage());

            return BrevoSubscription::Failed;
        }
    }

    /**
     * Il contatto esiste già su Brevo e non si è disiscritto dalle email.
     */
    private function isSubscribedContact(string $email): bool
    {
        $response = $this->client()->get(self::BASE_URL.'/'.rawurlencode($email));

        return $response->ok()
            && $response->json('email') !== null
            && $response->json('emailBlacklisted') !== true;
    }

    private function outcome(Response $response, string $source, BrevoSubscription $success): BrevoSubscription
    {
        if ($response->failed()) {
            Log::error('Brevo ('.$source.'): HTTP '.$response->status().' '.$response->body());

            return BrevoSubscription::Failed;
        }

        return $success;
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders(['api-key' => config('services.brevo.key')])
            ->acceptJson()
            ->timeout(10);
    }
}
