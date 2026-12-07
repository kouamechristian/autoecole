<?php

namespace App\Enum;

enum StatutSeance: string
{
    case PLANIFIEE = 'planifiee';
    case EFFECTUEE = 'effectuee';
    case ANNULEE = 'annulee';
    case ABSENCE = 'absence';

    public function label(): string
    {
        return match ($this) {
            self::PLANIFIEE => 'Planifiée',
            self::EFFECTUEE => 'Effectuée',
            self::ANNULEE => 'Annulée',
            self::ABSENCE => 'Absence',
        };
    }
}
