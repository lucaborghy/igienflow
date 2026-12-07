<?php

namespace App\Enums;

enum ContractStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Suspended = 'suspended';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Bozza',
            self::Active => 'Attivo',
            self::Suspended => 'Sospeso',
            self::Terminated => 'Cessato',
        };
    }

    /**
     * Variante del componente x-badge.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Active => 'success',
            self::Suspended => 'warning',
            self::Terminated => 'danger',
        };
    }

    /**
     * Stati raggiungibili da questo stato.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Active],
            self::Active => [self::Suspended, self::Terminated],
            self::Suspended => [self::Active, self::Terminated],
            self::Terminated => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->transitions(), true);
    }

    /**
     * Etichetta del pulsante che porta a questo stato.
     */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Draft => 'Torna in bozza',
            self::Active => 'Attiva',
            self::Suspended => 'Sospendi',
            self::Terminated => 'Termina',
        };
    }
}
