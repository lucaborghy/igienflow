<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'role', 'email', 'phone', 'is_primary'])]
class ClientContact extends Model
{
    use BelongsToTenant, HasFactory, HasUlids;

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Imposta questo referente come principale e toglie il flag agli altri dello stesso cliente.
     */
    public function makePrimary(): void
    {
        static::where('client_id', $this->client_id)
            ->whereKeyNot($this->getKey())
            ->update(['is_primary' => false]);

        $this->forceFill(['is_primary' => true])->save();
    }
}
