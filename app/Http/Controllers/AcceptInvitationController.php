<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptInvitationRequest;
use App\Models\Invitation;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pagina pubblica dell'invito: il dipendente sceglie la password e l'account viene creato.
 */
class AcceptInvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = Invitation::findValidByToken($token);

        if ($invitation === null) {
            return view('invitations.invalid');
        }

        $tenant = Tenant::findOrFail($invitation->tenant_id);
        $employee = $tenant->execute(fn () => $invitation->employee);

        return view('invitations.accept', [
            'token' => $token,
            'invitation' => $invitation,
            'companyName' => $tenant->name,
            'suggestedName' => $employee?->fullName(),
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $invitation = Invitation::findValidByToken($token);

        abort_if($invitation === null, 410, __('Questo invito non è più valido.'));

        if (User::where('email', $invitation->email)->exists()) {
            throw ValidationException::withMessages(['name' => __('Esiste già un account con questa email: accedi dalla pagina di login.')]);
        }

        $tenant = Tenant::findOrFail($invitation->tenant_id);

        $user = DB::transaction(fn () => $tenant->execute(function () use ($invitation, $request) {
            $user = new User([
                'name' => $request->validated('name'),
                'email' => $invitation->email,
                'password' => $request->validated('password'),
            ]);
            $user->forceFill([
                'tenant_id' => $invitation->tenant_id,
                'role' => $invitation->role,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();

            $invitation->employee->forceFill(['user_id' => $user->getKey()])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        }));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('Benvenuto! Il tuo account è pronto.'));
    }
}
