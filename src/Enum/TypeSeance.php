<?php

namespace App\Enum;

enum TypeSeance: string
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

    public function icone(): string
    {
        return match ($this) {
            self::CODE => 'signpost-split',
            self::CONDUITE => 'car-front',
        };
    }
}
