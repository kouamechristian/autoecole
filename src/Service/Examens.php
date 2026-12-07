<?php

namespace App\Service;

use App\Entity\Examen;
use App\Enum\ResultatExamen;
use App\Enum\StatutInscription;
use App\Enum\StatutParcours;
use App\Enum\TypeExamen;

/**
 * Règles des examens : conditions d'inscription et effets du résultat sur le parcours de l'élève.
 */
class Examens
{
    /** Statuts de parcours qui supposent le code déjà obtenu (y compris hors de l'application). */
    private const CODE_ACQUIS = [StatutParcours::CODE_OBTENU, StatutParcours::FORMATION_CONDUITE, StatutParcours::PERMIS_OBTENU];

    /**
     * Conditions d'inscription à l'examen.
     *
     * @return array<string, string> champ du formulaire => message
     */
    public function erreurs(Examen $examen): array
    {
        $inscription = $examen->getInscription();
        $type = $examen->getType();
        if (!$inscription || !$type) {
            return [];
        }
        $erreurs = [];
        if (null === $examen->getId() && StatutInscription::EN_COURS !== $inscription->getStatut()) {
            $erreurs['inscription'] = 'L\'inscription n\'est pas en cours : on ne peut pas y ajouter d\'examen.';
        }
        foreach ($inscription->getExamens() as $autre) {
            if ($autre === $examen || $autre->getType() !== $type) {
                continue;
            }
            if (ResultatExamen::ADMIS === $autre->getResultat()) {
                $erreurs['type'] = sprintf('L\'élève a déjà réussi l\'examen de %s (le %s).', mb_strtolower($type->label()), $autre->getDateExamen()->format('d/m/Y'));
            } elseif (ResultatExamen::EN_ATTENTE === $autre->getResultat()) {
                $erreurs['type'] = sprintf('L\'élève est déjà inscrit à l\'examen de %s du %s : saisissez d\'abord son résultat.', mb_strtolower($type->label()), $autre->getDateExamen()->format('d/m/Y'));
            }
        }
        if (TypeExamen::CONDUITE === $type && !$this->codeAcquis($examen)) {
            $erreurs['type'] = 'L\'examen de conduite n\'est possible qu\'après la réussite du code.';
        }

        return $erreurs;
    }

    /** Avertissements non bloquants (âge minimum de la catégorie). */
    public function avertissements(Examen $examen): array
    {
        $eleve = $examen->getInscription()?->getEleve();
        $categorie = $examen->getInscription()?->getForfait()?->getCategoriePermis();
        if ($eleve?->getDateNaissance() && $categorie && $examen->getDateExamen()) {
            $age = $eleve->getDateNaissance()->diff($examen->getDateExamen())->y;
            if ($age < $categorie->getAgeMinimum()) {
                return [sprintf('À la date de l\'examen, l\'élève aura %d ans : l\'âge minimum pour le permis %s est de %d ans.', $age, $categorie->getCode(), $categorie->getAgeMinimum())];
            }
        }

        return [];
    }

    /**
     * Enregistre le résultat et fait avancer (ou recule, en cas de correction) le parcours de l'élève.
     *
     * @return list<string> effets à signaler à l'utilisateur
     */
    public function changerResultat(Examen $examen, ResultatExamen $resultat): array
    {
        $ancien = $examen->getResultat();
        if ($ancien === $resultat) {
            return [];
        }
        $examen->setResultat($resultat);
        $inscription = $examen->getInscription();
        $eleve = $inscription->getEleve();
        $effets = [];

        if (ResultatExamen::ADMIS === $resultat) {
            if (TypeExamen::CODE === $examen->getType() && in_array($eleve->getStatutParcours(), [StatutParcours::INSCRIT, StatutParcours::FORMATION_CODE], true)) {
                $eleve->setStatutParcours(StatutParcours::CODE_OBTENU);
                $effets[] = 'Parcours de l\'élève : « Code obtenu ».';
            }
            if (TypeExamen::CONDUITE === $examen->getType()) {
                $eleve->setStatutParcours(StatutParcours::PERMIS_OBTENU);
                $inscription->setStatut(StatutInscription::TERMINEE);
                $effets[] = 'Parcours de l\'élève : « Permis obtenu » ; inscription terminée.';
            }
        } elseif (ResultatExamen::ADMIS === $ancien) {
            // Correction d'un résultat saisi par erreur : on revient à l'étape précédente.
            if (TypeExamen::CODE === $examen->getType() && StatutParcours::CODE_OBTENU === $eleve->getStatutParcours()) {
                $eleve->setStatutParcours(StatutParcours::FORMATION_CODE);
                $effets[] = 'Parcours de l\'élève remis à « En formation code ».';
            }
            if (TypeExamen::CONDUITE === $examen->getType()) {
                if (StatutParcours::PERMIS_OBTENU === $eleve->getStatutParcours()) {
                    $eleve->setStatutParcours(StatutParcours::FORMATION_CONDUITE);
                    $effets[] = 'Parcours de l\'élève remis à « En formation conduite ».';
                }
                if (StatutInscription::TERMINEE === $inscription->getStatut()) {
                    $inscription->setStatut(StatutInscription::EN_COURS);
                    $effets[] = 'Inscription remise « en cours ».';
                }
            }
        }

        return $effets;
    }

    private function codeAcquis(Examen $examen): bool
    {
        foreach ($examen->getInscription()->getExamens() as $autre) {
            if (TypeExamen::CODE === $autre->getType() && ResultatExamen::ADMIS === $autre->getResultat()) {
                return true;
            }
        }

        return in_array($examen->getInscription()->getEleve()->getStatutParcours(), self::CODE_ACQUIS, true);
    }
}
