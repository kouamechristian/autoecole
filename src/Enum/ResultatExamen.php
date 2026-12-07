<?php

namespace App\Enum;

enum ResultatExamen: string
{
    case EN_ATTENTE = 'en_attente';
    case ADMIS = 'admis';
    case AJOURNE = 'ajourne';
    case ABSENT = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::ADMIS => 'Admis',
            self::AJOURNE => 'Ajourné',
            self::ABSENT => 'Absent',
        };
    }

    /** Couleur Bootstrap du badge. */
    public function couleur(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'primary',
            self::ADMIS => 'success',
            self::AJOURNE => 'danger',
            self::ABSENT => 'secondary',
        };
    }
}
