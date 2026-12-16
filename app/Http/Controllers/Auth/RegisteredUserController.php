<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Integrations\BrevoDoubleOptIn;
use App\Models\User;
use App\Tenancy\RegisterTenant;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Registra una nuova impresa (tenant in prova) con il suo titolare. Se il titolare
     * spunta la casella facoltativa, la sua email va alla lista Brevo della prova (doppio opt-in):
     * un errore di Brevo viene registrato nei log ma non blocca la registrazione.
     *
     * @throws ValidationException
     */
    public function store(Request $request, RegisterTenant $registerTenant, BrevoDoubleOptIn $brevo): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'vat_number' => ['required', 'string', 'regex:/^\d{11}$/'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
            'marketing_consent' => ['nullable', 'boolean'],
        ], [
            'vat_number.regex' => __('La partita IVA deve contenere 11 cifre.'),
            'terms.accepted' => __('Per registrarti devi accettare i termini del servizio e l\'accordo sul trattamento dei dati.'),
        ]);

        $user = $registerTenant->handle($validated);

        if (config('demo.trial_list.enabled') && $request->boolean('marketing_consent')) {
            $list = config('demo.trial_list');
            $list['redirect_url'] = $list['redirect_url'] ?: url('/');

            $brevo->subscribe($user->email, $list, $request->ip());
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
