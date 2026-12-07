<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Intervention;
use App\Models\User;

/**
 * Calendario e interventi: titolare e capo squadra. La vista dell'operatore ("i miei interventi")
 * arriverà con l'app operatori.
 */
class InterventionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::TeamLeader);
    }

    public function view(User $user, Intervention $intervention): bool
    {
        return $this->viewAny($user) && $intervention->tenant_id === $user->tenant_id;
    }
}
