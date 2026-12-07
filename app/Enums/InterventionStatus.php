<?php

namespace App\Enums;

enum InterventionStatus: string
{
    case Planned = 'planned';
    case NeedsReview = 'needs_review';
    case Cancelled = 'cancelled';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Pianificato',
            self::NeedsReview => 'Da verificare',
            self::Cancelled => 'Annullato',
            self::Done => 'Eseguito',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Planned => 'neutral',
            self::NeedsReview => 'warning',
            self::Cancelled => 'danger',
            self::Done => 'success',
        };
    }
}
