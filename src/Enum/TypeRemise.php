<?php

namespace App\Enum;

enum TypeRemise: string
{
    case POURCENTAGE = 'pourcentage';
    case MONTANT = 'montant';

    public function label(): string
    {
        return match ($this) {
            self::POURCENTAGE => 'Pourcentage (%)',
            self::MONTANT => 'Montant fixe (FCFA)',
        };
    }
}
