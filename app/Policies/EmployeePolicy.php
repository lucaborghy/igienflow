<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\User;

/**
 * Dipendenti, loro indisponibilità e accessi: il titolare li gestisce,
 * il capo squadra li consulta, l'operatore non vi accede.
 */
class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::TeamLeader);
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->viewAny($user) && $employee->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }

    /**
     * Vale anche per indisponibilità, inviti e accesso all'app.
     */
    public function update(User $user, Employee $employee): bool
    {
        return $user->hasRole(Role::Owner) && $employee->tenant_id === $user->tenant_id;
    }
}
