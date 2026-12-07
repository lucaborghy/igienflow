<?php

namespace App\Enums;

enum BillingMode: string
{
    case Fixed = 'fixed';
    case Hourly = 'hourly';
    case PerVisit = 'per_visit';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Canone mensile',
            self::Hourly => 'A ore',
            self::PerVisit => 'A intervento',
            self::Mixed => 'Canone + extra',
        };
    }
}
