<?php

namespace App\Service;

use App\Entity\Agence;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Génère le numéro de reçu : REC-CODEAGENCE-ANNEE-SEQUENCE, ex. REC-AG01-2026-00001.
 * La séquence repart à 1 chaque année et pour chaque agence ; les reçus annulés gardent leur numéro.
 */
class NumeroRecuGenerateur
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function generer(Agence $agence, ?\DateTimeInterface $date = null): string
    {
        $prefixe = sprintf('REC-%s-%s-', $agence->getCode(), ($date ?? new \DateTimeImmutable())->format('Y'));

        $dernier = $this->em->createQuery(
            'SELECT p.numeroRecu FROM App\Entity\Paiement p WHERE p.numeroRecu LIKE :p ORDER BY p.numeroRecu DESC'
        )->setParameter('p', $prefixe.'%')->setMaxResults(1)->getOneOrNullResult();

        $sequence = $dernier ? ((int) substr($dernier['numeroRecu'], strlen($prefixe))) + 1 : 1;

        return $prefixe.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }
}
