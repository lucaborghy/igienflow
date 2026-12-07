<?php

namespace App\Enums;

/**
 * Motivo di un'indisponibilità. Volutamente generico: nessun dato sanitario
 * (una malattia si registra come "Assenza", senza dettagli).
 */
enum UnavailabilityReason: string
{
    case Vacation = 'vacation';
    case Leave = 'leave';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Vacation => 'Ferie',
            self::Leave => 'Assenza / permesso',
            self::Other => 'Altro',
        };
    }
}
