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

    /** Couleur Bootstrap du badge. */
    public function couleur(): string
    {
        return match ($this) {
            self::PLANIFIEE => 'primary',
            self::EFFECTUEE => 'success',
            self::ANNULEE => 'secondary',
            self::ABSENCE => 'danger',
        };
    }

    /** Statut final : la séance n'occupe plus le créneau (annulée) ou est terminée. */
    public function occupeLeCreneau(): bool
    {
        return self::ANNULEE !== $this;
    }
}
