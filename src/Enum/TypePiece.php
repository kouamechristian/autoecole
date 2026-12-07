<?php

namespace App\Enum;

/** Types de pièce d'identité proposés dans la fiche élève (stockés en texte). */
final class TypePiece
{
    public const CHOIX = [
        'CNI' => 'CNI',
        'Passeport' => 'Passeport',
        'Attestation d\'identité' => 'Attestation d\'identité',
        'Carte consulaire' => 'Carte consulaire',
        'Carte de séjour' => 'Carte de séjour',
    ];
}
