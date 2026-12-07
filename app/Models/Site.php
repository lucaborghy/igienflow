<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'address', 'city', 'postal_code', 'province', 'patron_day',
    'access_notes', 'keys_notes', 'access_from', 'access_to', 'status',
])]
class Site extends Model
{
    use BelongsToTenant, HasFactory, HasUlids, SoftDeletes;

    public const MONTHS = [
        1 => 'gennaio', 2 => 'febbraio', 3 => 'marzo', 4 => 'aprile', 5 => 'maggio', 6 => 'giugno',
        7 => 'luglio', 8 => 'agosto', 9 => 'settembre', 10 => 'ottobre', 11 => 'novembre', 12 => 'dicembre',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class)->orderBy('sort_order')->orderBy('name');
    }

    public function closures(): HasMany
    {
        return $this->hasMany(SiteClosure::class)->orderBy('starts_on');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class)->orderByDesc('starts_on');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address,
            trim("{$this->postal_code} {$this->city}"),
            $this->province ? "({$this->province})" : null,
        ])->filter()->implode(', ');
    }

    /**
     * Santo patrono in forma leggibile, es. "4 ottobre".
     */
    public function patronDayLabel(): ?string
    {
        if ($this->patron_day === null) {
            return null;
        }

        [$month, $day] = array_map('intval', explode('-', $this->patron_day));

        return $day.' '.(self::MONTHS[$month] ?? '');
    }
}
