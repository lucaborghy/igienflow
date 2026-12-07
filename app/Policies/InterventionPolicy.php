<?php

namespace App\Policies;

use App\Enums\InterventionStatus;
use App\Enums\Role;
use App\Models\Intervention;
use App\Models\User;

/**
 * Calendario e interventi: titolare e capo squadra vedono e pianificano.
 * La vista dell'operatore ("i miei interventi") arriverà con l'app operatori.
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

    /** Interventi extra creati a mano. */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Spostare, riassegnare, annullare: solo interventi pianificati o da verificare. */
    public function update(User $user, Intervention $intervention): bool
    {
        return $this->view($user, $intervention) && $intervention->isOpen();
    }

    public function restore(User $user, Intervention $intervention): bool
    {
        return $this->view($user, $intervention) && $intervention->status === InterventionStatus::Cancelled;
    }

    /** Tornare alla pianificazione automatica dopo una modifica manuale. */
    public function reset(User $user, Intervention $intervention): bool
    {
        return $this->view($user, $intervention) && $intervention->canReturnToSchedule();
    }

    /** Si eliminano solo gli extra non eseguiti; i ricorrenti si annullano. */
    public function delete(User $user, Intervention $intervention): bool
    {
        return $this->view($user, $intervention) && $intervention->isExtra() && $intervention->status !== InterventionStatus::Done;
    }
}
