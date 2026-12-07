<?php

namespace App\Enums;

/**
 * Ogni quanto si svolge un'attività del contratto. Il generatore aggancerà l'attività
 * alle visite dovute: ad esempio "mensile" alla prima visita del mese.
 */
enum TaskFrequency: string
{
    case EveryVisit = 'every_visit';
    case Weekly = 'weekly';
    case EveryNWeeks = 'every_n_weeks';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::EveryVisit => 'A ogni visita',
            self::Weekly => 'Una volta a settimana',
            self::EveryNWeeks => 'Ogni N settimane',
            self::Monthly => 'Una volta al mese',
            self::Quarterly => 'Ogni tre mesi',
            self::Yearly => 'Una volta all\'anno',
        };
    }
}
