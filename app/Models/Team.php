<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'color', 'is_active'])]
class Team extends Model
{
    use BelongsToTenant, HasFactory, HasUlids;

    public const COLORS = ['#10B981', '#3B82F6', '#F59E0B', '#8B5CF6', '#EC4899', '#14B8A6', '#EF4444', '#64748B'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'team_members')
            ->withPivot('is_leader', 'tenant_id')
            ->withTimestamps()
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    /**
     * Sostituisce i membri della squadra indicando il capo squadra (uno solo, facoltativo).
     *
     * @param  list<string>  $employeeIds
     */
    public function syncMembers(array $employeeIds, ?string $leaderId): void
    {
        $this->members()->sync(collect($employeeIds)->mapWithKeys(fn (string $id) => [
            $id => ['is_leader' => $id === $leaderId, 'tenant_id' => $this->tenant_id],
        ])->all());
    }
}
