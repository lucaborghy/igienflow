<?php

namespace App\Enums;

/**
 * Cosa fare quando una visita cade in un giorno festivo (nazionale, patrono, chiusura della sede).
 */
enum HolidayPolicy: string
{
    case Skip = 'skip';
    case Anticipate = 'anticipate';
    case Postpone = 'postpone';
    case Work = 'work';

    public function label(): string
    {
        return match ($this) {
            self::Skip => 'Salta la visita',
            self::Anticipate => 'Anticipa al giorno lavorativo precedente',
            self::Postpone => 'Posticipa al giorno lavorativo successivo',
            self::Work => 'Si lavora comunque',
        };
    }
}
