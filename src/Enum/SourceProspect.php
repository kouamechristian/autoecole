<?php

namespace App\Enum;

enum SourceProspect: string
{
    case SITE = 'site';
    case TELEPHONE = 'telephone';
    case WHATSAPP = 'whatsapp';
    case PASSAGE = 'passage';
    case AUTRE = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::SITE => 'Site web',
            self::TELEPHONE => 'Téléphone',
            self::WHATSAPP => 'WhatsApp',
            self::PASSAGE => 'Passage en agence',
            self::AUTRE => 'Autre',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::SITE => 'globe',
            self::TELEPHONE => 'telephone',
            self::WHATSAPP => 'whatsapp',
            self::PASSAGE => 'shop',
            self::AUTRE => 'three-dots',
        };
    }
}
