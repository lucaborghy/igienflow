<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Owner = 'owner';
    case TeamLeader = 'team_leader';
    case Operator = 'operator';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super amministratore',
            self::Owner => 'Titolare',
            self::TeamLeader => 'Capo squadra',
            self::Operator => 'Operatore',
        };
    }

    /** Ruoli che un titolare può assegnare ai propri utenti. */
    public static function assignable(): array
    {
        return [self::Owner, self::TeamLeader, self::Operator];
    }
}
