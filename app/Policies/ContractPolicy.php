<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Contract;
use App\Models\User;

/**
 * Contratti, regole di visita e attività: il titolare li gestisce, il capo squadra li consulta.
 * Un contratto cessato resta in sola lettura.
 */
class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::TeamLeader);
    }

    public function view(User $user, Contract $contract): bool
    {
        return $this->viewAny($user) && $contract->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }

    public function update(User $user, Contract $contract): bool
    {
        return $user->hasRole(Role::Owner) && $contract->tenant_id === $user->tenant_id && $contract->isEditable();
    }

    public function changeStatus(User $user, Contract $contract): bool
    {
        return $user->hasRole(Role::Owner) && $contract->tenant_id === $user->tenant_id;
    }
}
