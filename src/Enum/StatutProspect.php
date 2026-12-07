<?php

namespace App\Enum;

enum StatutProspect: string
{
    case NOUVEAU = 'nouveau';
    case RAPPELE = 'rappele';
    case INTERESSE = 'interesse';
    case INSCRIT = 'inscrit';
    case PERDU = 'perdu';

    public function label(): string
    {
        return match ($this) {
            self::NOUVEAU => 'Nouveau',
            self::RAPPELE => 'Rappelé',
            self::INTERESSE => 'Intéressé',
            self::INSCRIT => 'Inscrit',
            self::PERDU => 'Perdu',
        };
    }

    public function couleur(): string
    {
        return match ($this) {
            self::NOUVEAU => 'primary',
            self::RAPPELE => 'info',
            self::INTERESSE => 'warning',
            self::INSCRIT => 'success',
            self::PERDU => 'secondary',
        };
    }
}
