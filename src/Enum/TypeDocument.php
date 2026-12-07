<?php

namespace App\Enum;

enum TypeDocument: string
{
    case CNI = 'cni';
    case PHOTO_IDENTITE = 'photo_identite';
    case CERTIFICAT_MEDICAL = 'certificat_medical';
    case EXTRAIT_NAISSANCE = 'extrait_naissance';
    case AUTRE = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::CNI => 'Pièce d\'identité (CNI)',
            self::PHOTO_IDENTITE => 'Photo d\'identité',
            self::CERTIFICAT_MEDICAL => 'Certificat médical',
            self::EXTRAIT_NAISSANCE => 'Extrait de naissance',
            self::AUTRE => 'Autre document',
        };
    }

    /** @return list<self> Pièces obligatoires du dossier élève. */
    public static function requis(): array
    {
        return [self::CNI, self::PHOTO_IDENTITE, self::CERTIFICAT_MEDICAL, self::EXTRAIT_NAISSANCE];
    }
}
