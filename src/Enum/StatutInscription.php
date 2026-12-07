<?php

namespace App\Enum;

enum StatutInscription: string
{
    case EN_COURS = 'en_cours';
    case TERMINEE = 'terminee';
    case ABANDONNEE = 'abandonnee';
    case SUSPENDUE = 'suspendue';

    public function label(): string
    {
        return match ($this) {
            self::EN_COURS => 'En cours',
            self::TERMINEE => 'Terminée',
            self::ABANDONNEE => 'Abandonnée',
            self::SUSPENDUE => 'Suspendue',
        };
    }
}
