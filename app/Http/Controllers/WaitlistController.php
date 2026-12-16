<?php

namespace App\Http\Controllers;

use DateTimeZone;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Iscrizione alla lista d'attesa dalla home: il contatto va su Brevo con doppio opt-in.
 *
 * Antispam come nel modulo newsletter di lucaborghese.it: honeypot e token mancante o
 * falsificato danno un finto successo, l'invio troppo rapido chiede di riprovare,
 * il limite per IP è sulla rotta. La prova del consenso resta su Brevo, negli attributi
 * del contatto e nella conferma del doppio opt-in.
 */
class WaitlistController extends Controller
{
    private const BREVO_DOUBLE_OPT_IN_URL = 'https://api.brevo.com/v3/contacts/doubleOptinConfirmation';

    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(config('demo.waitlist.enabled'), 404);

        if (filled($request->input('website'))) {
            return $this->succeeded();
        }

        $secondsSinceFormShown = $this->secondsSinceFormShown((string) $request->input('token'));

        if ($secondsSinceFormShown === null) {
            return $this->succeeded();
        }

        if ($secondsSinceFormShown < config('demo.waitlist.min_seconds')) {
            return $this->failed(__('Un attimo… riprova tra qualche secondo.'));
        }

        if ($secondsSinceFormShown > config('demo.waitlist.max_seconds')) {
            return $this->failed(__('La pagina è aperta da molto tempo: ricaricala e riprova.'));
        }

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:254'],
            'consent' => ['accepted'],
        ], [
            'email.required' => __('Inserisci un indirizzo email valido.'),
            'email.email' => __('Inserisci un indirizzo email valido.'),
            'consent.accepted' => __('Per iscriverti devi accettare l\'informativa privacy.'),
        ]);

        if ($validator->fails()) {
            return redirect()->to(url('/').'#lista-attesa')->withErrors($validator, 'waitlist')->withInput();
        }

        if (! $this->sendToBrevo($validator->validated()['email'], (string) $request->ip())) {
            return $this->failed(__('Iscrizione non riuscita, riprova più tardi.'));
        }

        return $this->succeeded();
    }

    /**
     * Token del modulo: il momento in cui è stato mostrato, cifrato con la chiave dell'app.
     */
    public static function formToken(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    private function secondsSinceFormShown(string $token): ?int
    {
        try {
            $shownAt = Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($shownAt) ? now()->getTimestamp() - (int) $shownAt : null;
    }

    private function sendToBrevo(string $email, string $ip): bool
    {
        $attributes = [
            'FONTE' => config('demo.waitlist.source'),
            'CONSENSO_VERSIONE' => config('demo.waitlist.consent_version'),
            'CONSENSO_DATA' => now()->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d H:i:s T'),
        ];

        if (config('demo.waitlist.save_ip')) {
            $attributes['IP_ISCRIZIONE'] = $ip;
        }

        try {
            $response = Http::withHeaders(['api-key' => config('services.brevo.key')])
                ->acceptJson()
                ->timeout(10)
                ->post(self::BREVO_DOUBLE_OPT_IN_URL, [
                    'email' => $email,
                    'includeListIds' => [config('demo.waitlist.list_id')],
                    'templateId' => config('demo.waitlist.doi_template_id'),
                    'redirectionUrl' => config('demo.waitlist.redirect_url') ?: url('/'),
                    'attributes' => $attributes,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('Lista d\'attesa Brevo: '.$exception->getMessage());

            return false;
        }

        if ($response->failed()) {
            Log::error('Lista d\'attesa Brevo: HTTP '.$response->status().' '.$response->body());

            return false;
        }

        return true;
    }

    private function succeeded(): RedirectResponse
    {
        return redirect()->to(url('/').'#lista-attesa')
            ->with('waitlist_status', __('Quasi fatto! Controlla la tua email e clicca sul link per confermare l\'iscrizione.'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->to(url('/').'#lista-attesa')->withErrors(['email' => $message], 'waitlist')->withInput();
    }
}
