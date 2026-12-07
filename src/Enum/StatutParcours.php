<?php

namespace App\Enum;

enum StatutParcours: string
{
    case INSCRIT = 'inscrit';
    case FORMATION_CODE = 'formation_code';
    case CODE_OBTENU = 'code_obtenu';
    case FORMATION_CONDUITE = 'formation_conduite';
    case PERMIS_OBTENU = 'permis_obtenu';
    case ABANDON = 'abandon';

    public function label(): string
    {
        return match ($this) {
            self::INSCRIT => 'Inscrit',
            self::FORMATION_CODE => 'En formation code',
            self::CODE_OBTENU => 'Code obtenu',
            self::FORMATION_CONDUITE => 'En formation conduite',
            self::PERMIS_OBTENU => 'Permis obtenu',
            self::ABANDON => 'Abandon',
        };
    }

    /** Couleur Bootstrap du badge. */
    public function couleur(): string
    {
        return match ($this) {
            self::INSCRIT => 'secondary',
            self::FORMATION_CODE, self::FORMATION_CONDUITE => 'primary',
            self::CODE_OBTENU => 'info',
            self::PERMIS_OBTENU => 'success',
            self::ABANDON => 'danger',
        };
    }
}
