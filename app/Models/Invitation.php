<?php

namespace App\Models;

use App\Enums\Role;
use App\Tenancy\BelongsToTenant;
use App\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Invito di un dipendente ad accedere all'app. Si crea con Invitation::issue(), che
 * restituisce anche il token in chiaro da mettere nel link (nel database resta solo l'hash).
 */
class Invitation extends Model
{
    use BelongsToTenant, HasUlids;

    public const VALID_DAYS = 7;

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Crea un nuovo invito per il dipendente, annullando quelli in sospeso.
     *
     * @return array{0: Invitation, 1: string} l'invito e il token in chiaro
     */
    public static function issue(Employee $employee, string $email, Role $role, ?User $invitedBy): array
    {
        $employee->invitations()->whereNull('accepted_at')->delete();

        $token = Str::random(64);

        $invitation = new static;
        $invitation->forceFill([
            'employee_id' => $employee->getKey(),
            'email' => mb_strtolower($email),
            'role' => $role,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::VALID_DAYS),
            'invited_by' => $invitedBy?->getKey(),
        ])->save();

        return [$invitation, $token];
    }

    /**
     * Trova un invito valido dal token del link. Gira fuori dal contesto tenant
     * (la pagina di accettazione è pubblica), quindi ignora volutamente il global scope.
     */
    public static function findValidByToken(string $token): ?self
    {
        return static::withoutGlobalScope(TenantScope::class)
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
