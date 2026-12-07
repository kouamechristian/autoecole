<?php

namespace App\Enum;

enum CategoriePermis: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';
    case E = 'E';

    public function label(): string
    {
        return match ($this) {
            self::A => 'Permis A',
            self::B => 'Permis B',
            self::C => 'Permis C',
            self::D => 'Permis D',
            self::E => 'Permis E',
        };
    }
}
