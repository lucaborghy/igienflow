<?php

namespace App\Http\Controllers;

use App\Enums\BrevoSubscription;
use App\Http\Integrations\BrevoDoubleOptIn;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

/**
 * Richiesta di ricontatto per uno sviluppo su misura dalla home: il contatto va su Brevo con doppio opt-in.
 *
 * Antispam come nel modulo newsletter di lucaborghese.it: honeypot e token mancante o
 * falsificato danno un finto successo, l'invio troppo rapido chiede di riprovare,
 * il limite per IP è sulla rotta. La prova del consenso resta su Brevo, negli attributi
 * del contatto e nella conferma del doppio opt-in.
 */
class WaitlistController extends Controller
{
    public function __invoke(Request $request, BrevoDoubleOptIn $brevo): RedirectResponse
    {
        abort_unless(config('demo.waitlist.enabled'), 404);

        if (filled($request->input('website'))) {
            return $this->succeeded();
        }

        $secondsSinceFormShown = self::secondsSinceFormShown((string) $request->input('token'));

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
            return redirect()->to(url('/').'#su-misura')->withErrors($validator, 'waitlist')->withInput();
        }

        $list = config('demo.waitlist');
        $list['redirect_url'] = $list['redirect_url'] ?: url('/');

        $subscription = $brevo->subscribe($validator->validated()['email'], $list, $request->ip());

        if (! $subscription->succeeded()) {
            return $this->failed(__('Iscrizione non riuscita, riprova più tardi.'));
        }

        if ($subscription === BrevoSubscription::AddedExisting) {
            return redirect()->to(url('/').'#su-misura')
                ->with('waitlist_status', __('Grazie! Ho ricevuto la tua richiesta: ti ricontatto io a breve.'));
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

    /**
     * Secondi passati da quando il modulo è stato mostrato; null se il token manca o è falsificato.
     */
    public static function secondsSinceFormShown(string $token): ?int
    {
        try {
            $shownAt = Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($shownAt) ? now()->getTimestamp() - (int) $shownAt : null;
    }

    private function succeeded(): RedirectResponse
    {
        return redirect()->to(url('/').'#su-misura')
            ->with('waitlist_status', __('Quasi fatto! Controlla la tua email e clicca sul link per confermare: poi ti ricontatto io.'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->to(url('/').'#su-misura')->withErrors(['email' => $message], 'waitlist')->withInput();
    }
}
