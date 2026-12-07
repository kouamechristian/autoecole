<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('fcfa', [$this, 'fcfa']),
        ];
    }

    /** Formate un montant entier en FCFA : 150 000 FCFA. */
    public function fcfa(?int $montant): string
    {
        return number_format((int) $montant, 0, ',', "\u{202F}").' FCFA';
    }
}
