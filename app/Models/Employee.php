<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dipendente dell'impresa: la risorsa che si pianifica.
 * L'account per entrare nell'app (user_id) è facoltativo e nasce da un invito accettato.
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone', 'weekly_hours', 'hired_on', 'left_on', 'is_active'])]
class Employee extends Model
{
    use BelongsToTenant, HasFactory, HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'weekly_hours' => 'decimal:2',
            'hired_on' => 'date',
            'left_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->first_name, 0, 1).mb_substr($this->last_name, 0, 1));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members')
            ->withPivot('is_leader', 'tenant_id')
            ->withTimestamps()
            ->orderBy('name');
    }

    public function unavailabilities(): HasMany
    {
        return $this->hasMany(EmployeeUnavailability::class)->orderBy('starts_at');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * Invito non ancora accettato (scaduto o no). Invitation::issue() ne lascia al massimo uno.
     */
    public function pendingInvitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->whereNull('accepted_at');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('last_name')->orderBy('first_name');
    }
}
