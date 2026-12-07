<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::TeamLeader);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }

    public function update(User $user, Team $team): bool
    {
        return $user->hasRole(Role::Owner) && $team->tenant_id === $user->tenant_id;
    }
}
