<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\InvitationRequest;
use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Tenant;
use App\Notifications\EmployeeInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class EmployeeInvitationController extends Controller
{
    /**
     * Invia (o reinvia, sostituendo il precedente) l'invito ad accedere.
     */
    public function store(InvitationRequest $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $tenant = Tenant::current();

        // Nella demo condivisa gli inviti partirebbero verso indirizzi scelti da chiunque.
        if ($tenant->isDemo()) {
            return back()->with('warning', __('Negli accessi demo condivisi gli inviti sono disattivati. Registra un\'impresa di prova per provarli.'));
        }

        // Limite giornaliero per impresa: l'app non deve diventare un modo per mandare email a raffica.
        $limiterKey = 'invitations:'.$tenant->id;
        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('demo.invitations_per_day'))) {
            return back()->with('warning', __('Hai raggiunto il numero massimo di inviti per oggi. Riprova domani.'));
        }
        RateLimiter::hit($limiterKey, 86400);

        if ($employee->user_id !== null) {
            throw ValidationException::withMessages(['email' => __('Questo dipendente ha già un accesso.')]);
        }

        [$invitation, $token] = Invitation::issue(
            $employee,
            $request->validated('email'),
            Role::from($request->validated('role')),
            $request->user(),
        );

        if ($employee->email === null) {
            $employee->update(['email' => $invitation->email]);
        }

        Notification::route('mail', $invitation->email)
            ->notify(new EmployeeInvitation($invitation, $token, Tenant::current()->name));

        return redirect()->route('employees.show', $employee)
            ->with('success', __('Invito inviato a :email.', ['email' => $invitation->email]));
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $employee->invitations()->whereNull('accepted_at')->delete();

        return redirect()->route('employees.show', $employee)->with('success', __('Invito annullato.'));
    }
}
