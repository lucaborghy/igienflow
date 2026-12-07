<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Client;
use App\Models\User;

/**
 * Clienti e loro referenti: il titolare li gestisce, il capo squadra li consulta,
 * l'operatore non vi accede. L'isolamento tra imprese è garantito dal global scope.
 */
class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Owner, Role::TeamLeader);
    }

    public function view(User $user, Client $client): bool
    {
        return $this->viewAny($user) && $client->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Owner);
    }

    /**
     * Vale anche per referenti e nuove sedi del cliente.
     */
    public function update(User $user, Client $client): bool
    {
        return $user->hasRole(Role::Owner) && $client->tenant_id === $user->tenant_id;
    }
}
