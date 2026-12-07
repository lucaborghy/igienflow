<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\User;

/**
 * Catalogo attività: il titolare lo gestisce, il capo squadra lo consulta,
 * l'operatore non vi accede. L'isolamento tra imprese è garantito dal global scope.
 */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::TeamLeader);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }

    public function update(User $user, Activity $activity): bool
    {
        return $user->hasRole(Role::Owner) && $activity->tenant_id === $user->tenant_id;
    }
}
