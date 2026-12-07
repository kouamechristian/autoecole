<?php

namespace App\Service;

use App\Entity\Inscription;
use App\Entity\Seance;
use App\Enum\StatutSeance;
use App\Enum\TypeSeance;
use App\Repository\SeanceRepository;

/**
 * Règles du planning : conflits de créneaux et décompte des heures du forfait.
 */
class Planning
{
    /** Durées proposées, en heures entières (le décompte du forfait se fait en heures). */
    public const DUREES = [1, 2, 3];

    public function __construct(private readonly SeanceRepository $seances)
    {
    }

    /**
     * Conflits du créneau de la séance avec les autres séances non annulées.
     *
     * @return array<string, string> champ du formulaire => message
     */
    public function conflits(Seance $seance): array
    {
        $debut = $seance->getDebut();
        $fin = $seance->getFin();
        if (!$debut || !$fin || !$seance->getInscription()) {
            return [];
        }
        $erreurs = [];
        $formatter = fn (Seance $s) => $s->getDebut()->format('H:i').'–'.$s->getFin()->format('H:i');

        if ($autre = $this->seances->chevauchements($debut, $fin, $seance->getId(), ['eleve' => $seance->getInscription()->getEleve()])[0] ?? null) {
            $erreurs['heure'] = sprintf("L'élève a déjà une séance de %s de %s.", mb_strtolower($autre->getType()->label()), $formatter($autre));
        }
        // Le code se fait en salle, en groupe : seul un moniteur de conduite ne peut pas être à deux endroits.
        if (TypeSeance::CONDUITE === $seance->getType() && $seance->getMoniteur()
            && $autre = $this->seances->chevauchements($debut, $fin, $seance->getId(), ['moniteur' => $seance->getMoniteur()])[0] ?? null) {
            $erreurs['moniteur'] = sprintf('%s conduit déjà avec %s de %s.', $seance->getMoniteur()->getNomComplet(), $autre->getInscription()->getEleve()->getNomComplet(), $formatter($autre));
        }
        if (TypeSeance::CONDUITE === $seance->getType() && '' !== trim((string) $seance->getVehicule())
            && $autre = $this->seances->chevauchements($debut, $fin, $seance->getId(), ['vehicule' => trim($seance->getVehicule())])[0] ?? null) {
            $erreurs['vehicule'] = sprintf('Le véhicule %s est déjà réservé de %s.', $seance->getVehicule(), $formatter($autre));
        }

        return $erreurs;
    }

    /**
     * Change le statut d'une séance et met à jour les heures restantes du forfait :
     * seule une séance « effectuée » est décomptée ; revenir en arrière rend les heures.
     */
    public function changerStatut(Seance $seance, StatutSeance $statut): void
    {
        $ancien = $seance->getStatut();
        if ($ancien === $statut) {
            return;
        }
        $heures = intdiv($seance->getDureeMinutes(), 60);
        if (StatutSeance::EFFECTUEE === $ancien) {
            $this->ajusterHeures($seance->getInscription(), $seance->getType(), +$heures);
        }
        if (StatutSeance::EFFECTUEE === $statut) {
            $this->ajusterHeures($seance->getInscription(), $seance->getType(), -$heures);
        }
        $seance->setStatut($statut);
    }

    /** Heures restantes du forfait pour ce type, moins les séances déjà planifiées (prévision). */
    public function heuresDisponibles(Inscription $inscription, TypeSeance $type, ?Seance $sauf = null): int
    {
        $restantes = TypeSeance::CODE === $type ? $inscription->getHeuresCodeRestantes() : $inscription->getHeuresConduiteRestantes();
        foreach ($inscription->getSeances() as $s) {
            if ($s !== $sauf && $s->getType() === $type && StatutSeance::PLANIFIEE === $s->getStatut()) {
                $restantes -= intdiv($s->getDureeMinutes(), 60);
            }
        }

        return $restantes;
    }

    private function ajusterHeures(Inscription $inscription, TypeSeance $type, int $delta): void
    {
        if (TypeSeance::CODE === $type) {
            $inscription->setHeuresCodeRestantes($inscription->getHeuresCodeRestantes() + $delta);
        } else {
            $inscription->setHeuresConduiteRestantes($inscription->getHeuresConduiteRestantes() + $delta);
        }
    }
}
