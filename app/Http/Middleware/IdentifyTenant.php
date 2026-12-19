<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login unico, un'impresa per utente: il tenant si ricava dall'utente autenticato.
 *
 * In config/multitenancy.php 'tenant_finder' => null: il finder del pacchetto gira all'inizio
 * della richiesta, prima dell'autenticazione, quindi qui il tenant viene reso corrente dopo 'auth'.
 *
 * Fa parte del gruppo 'tenant' (bootstrap/app.php), usato come ->middleware(['auth', 'verified', 'tenant']),
 * ed è in priorità prima di SubstituteBindings: il route model binding avviene con il tenant già corrente.
 */
class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if($user === null || $user->tenant_id === null, 403);
        abort_unless($user->is_active, 403, 'Account disattivato.');

        $tenant = $user->tenant;
        abort_if($tenant->status === 'cancelled', 403, 'Abbonamento disdetto.');

        // Esegue anche le switch_tenant_tasks (prefisso cache, disco "tenant").
        $tenant->makeCurrent();

        // In sola lettura (prova scaduta o abbonamento non pagato) sono ammesse solo letture
        // e le rotte dell'area abbonamento.
        if ($tenant->isReadOnly()
            && ! $request->isMethodSafe()
            && ! $request->routeIs('billing.*')) {
            $redirect = Route::has('billing.index') ? redirect()->route('billing.index') : back();

            $message = config('demo.enabled')
                ? __('La prova gratuita è terminata: i dati restano consultabili in sola lettura fino alla cancellazione automatica.')
                    .(config('demo.waitlist.enabled') ? ' '.__('Ti serve un gestionale su misura per la tua impresa? Lascia la tua email nella home page e ti ricontatto.') : '')
                : __('Il tuo account è in sola lettura: rinnova l\'abbonamento per continuare.');

            return $redirect->with('warning', $message);
        }

        return $next($request);
    }
}
