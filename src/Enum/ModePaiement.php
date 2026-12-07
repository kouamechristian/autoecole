<?php

namespace App\Enum;

enum ModePaiement: string
{
    case ESPECES = 'especes';
    case MOBILE_MONEY = 'mobile_money';
    case VIREMENT = 'virement';
    case CHEQUE = 'cheque';

    public function label(): string
    {
        return match ($this) {
            self::ESPECES => 'Espèces',
            self::MOBILE_MONEY => 'Mobile Money',
            self::VIREMENT => 'Virement',
            self::CHEQUE => 'Chèque',
        };
    }
}
