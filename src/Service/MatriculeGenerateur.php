<?php

namespace App\Service;

use App\Entity\Agence;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Génère le matricule élève : CODEAGENCE-ANNEE-SEQUENCE, ex. AG01-2026-0001.
 * La séquence repart à 1 chaque année et pour chaque agence.
 */
class MatriculeGenerateur
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function generer(Agence $agence, ?\DateTimeInterface $date = null): string
    {
        $prefixe = sprintf('%s-%s-', $agence->getCode(), ($date ?? new \DateTimeImmutable())->format('Y'));

        $dernier = $this->em->createQuery(
            'SELECT e.matricule FROM App\Entity\Eleve e WHERE e.matricule LIKE :p ORDER BY e.matricule DESC'
        )->setParameter('p', $prefixe.'%')->setMaxResults(1)->getOneOrNullResult();

        $sequence = $dernier ? ((int) substr($dernier['matricule'], strlen($prefixe))) + 1 : 1;

        return $prefixe.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
