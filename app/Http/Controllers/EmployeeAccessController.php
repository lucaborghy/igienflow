<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Ruolo e attivazione dell'account di un dipendente. Il titolare non si gestisce da qui.
 */
class EmployeeAccessController extends Controller
{
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        if (Tenant::current()->isDemo()) {
            return back()->with('warning', __('Negli accessi demo condivisi ruoli e accessi non si possono modificare, per non bloccare gli altri visitatori.'));
        }

        $user = $employee->user;

        abort_if($user === null || ! $user->hasRole(Role::Operator, Role::TeamLeader), 404);

        $validated = $request->validate([
            'role' => ['required', Rule::in([Role::Operator->value, Role::TeamLeader->value])],
        ]);

        $user->forceFill([
            'role' => Role::from($validated['role']),
            'is_active' => $request->boolean('is_active'),
        ])->save();

        if (! $user->is_active) {
            // Chiude subito le sessioni aperte dell'utente disattivato (driver di sessione database).
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
        }

        return redirect()->route('employees.show', $employee)->with('success', __('Accesso aggiornato.'));
    }
}
