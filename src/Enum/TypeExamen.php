<?php

namespace App\Enum;

enum TypeExamen: string
{
    case CODE = 'code';
    case CONDUITE = 'conduite';

    public function label(): string
    {
        return match ($this) {
            self::CODE => 'Code',
            self::CONDUITE => 'Conduite',
        };
    }
}
