<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Site;
use App\Models\User;

/**
 * Sedi e loro ambienti: stesse regole dei clienti.
 */
class SitePolicy
{
    public function view(User $user, Site $site): bool
    {
        return $user->hasRole(Role::Owner, Role::TeamLeader) && $site->tenant_id === $user->tenant_id;
    }

    /**
     * Vale anche per gli ambienti della sede.
     */
    public function update(User $user, Site $site): bool
    {
        return $user->hasRole(Role::Owner) && $site->tenant_id === $user->tenant_id;
    }
}
