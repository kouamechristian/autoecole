<?php

namespace App\Twig;

use App\Entity\Agence;
use App\Repository\AgenceRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    /** @var list<Agence>|null */
    private ?array $agencesActives = null;

    public function __construct(private readonly AgenceRepository $agences)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('fcfa', [$this, 'fcfa']),
            new TwigFilter('tel_lien', [$this, 'telLien']),
            new TwigFilter('date_longue', [$this, 'dateLongue']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('agences_actives', [$this, 'agencesActives']),
        ];
    }

    /** Formate un montant entier en FCFA : 150 000 FCFA. */
    public function fcfa(?int $montant): string
    {
        return number_format((int) $montant, 0, ',', "\u{202F}").' FCFA';
    }

    /** Numéro affiché « +225 27 22 00 00 00 » → valeur de lien tel: « +2252722000000 ». */
    public function telLien(?string $numero): string
    {
        return (string) preg_replace('/[^0-9+]/', '', (string) $numero);
    }

    /**
     * Date en français selon un motif ICU : par défaut « lundi 7 décembre 2026 »,
     * « EEE d MMM » donne « lun. 7 déc. ».
     */
    public function dateLongue(\DateTimeInterface|string|null $date = 'now', string $motif = 'EEEE d MMMM y'): string
    {
        $date = $date instanceof \DateTimeInterface ? $date : new \DateTimeImmutable($date ?? 'now');
        $format = new \IntlDateFormatter('fr_FR', \IntlDateFormatter::FULL, \IntlDateFormatter::NONE, $date->getTimezone(), null, $motif);

        return (string) $format->format($date);
    }

    /** @return list<Agence> agences actives, pour le site public (une seule requête par page). */
    public function agencesActives(): array
    {
        return $this->agencesActives ??= $this->agences->findBy(['actif' => true], ['code' => 'ASC']);
    }
}
