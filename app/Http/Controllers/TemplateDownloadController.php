<?php

namespace App\Http\Controllers;

use App\Enums\BrevoSubscription;
use App\Http\Integrations\BrevoDoubleOptIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Pagina per scaricare il modello Excel gratuito del calendario degli interventi.
 *
 * L'email va su una lista Brevo con doppio opt-in: chi clicca il link di conferma atterra
 * sulla pagina "grazie" con il file. Chi è già su Brevo viene aggiunto subito alla lista
 * e va direttamente alla pagina del file. Antispam come la richiesta di sviluppo su misura.
 */
class TemplateDownloadController extends Controller
{
    public function show(): View
    {
        abort_unless(config('demo.template_list.enabled'), 404);

        return view('template.show');
    }

    public function store(Request $request, BrevoDoubleOptIn $brevo): RedirectResponse
    {
        abort_unless(config('demo.template_list.enabled'), 404);

        if (filled($request->input('website'))) {
            return $this->succeeded();
        }

        $secondsSinceFormShown = WaitlistController::secondsSinceFormShown((string) $request->input('token'));

        if ($secondsSinceFormShown === null) {
            return $this->succeeded();
        }

        if ($secondsSinceFormShown < config('demo.template_list.min_seconds')) {
            return $this->failed(__('Un attimo… riprova tra qualche secondo.'));
        }

        if ($secondsSinceFormShown > config('demo.template_list.max_seconds')) {
            return $this->failed(__('La pagina è aperta da molto tempo: ricaricala e riprova.'));
        }

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:254'],
            'consent' => ['accepted'],
        ], [
            'email.required' => __('Inserisci un indirizzo email valido.'),
            'email.email' => __('Inserisci un indirizzo email valido.'),
            'consent.accepted' => __('Per ricevere il modello devi accettare l\'informativa privacy.'),
        ]);

        if ($validator->fails()) {
            return redirect()->route('template.show')->withErrors($validator, 'template')->withInput();
        }

        $list = config('demo.template_list');
        $list['redirect_url'] = route('template.thanks');

        $subscription = $brevo->subscribe($validator->validated()['email'], $list, $request->ip());

        if (! $subscription->succeeded()) {
            return $this->failed(__('Invio non riuscito, riprova più tardi.'));
        }

        if ($subscription === BrevoSubscription::AddedExisting) {
            return redirect()->route('template.thanks');
        }

        return $this->succeeded();
    }

    public function thanks(): View
    {
        abort_unless(config('demo.template_list.enabled'), 404);

        return view('template.thanks', ['fileUrl' => asset(config('demo.template_list.file'))]);
    }

    private function succeeded(): RedirectResponse
    {
        return redirect()->route('template.show')
            ->with('template_status', __('Ci sei quasi! Controlla la tua email e clicca sul link di conferma: subito dopo scarichi il modello.'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('template.show')->withErrors(['email' => $message], 'template')->withInput();
    }
}
