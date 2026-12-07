<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\Inscription;
use App\Enum\StatutInscription;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Inscription>
 */
class InscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Inscription::class);
    }

    /**
     * Inscriptions en cours ou suspendues qui ont encore un reste à payer, plus gros soldes d'abord.
     * Le reste est calculé en PHP (Inscription::getResteAPayer) pour garder une seule règle de calcul.
     *
     * @return list<Inscription>
     */
    public function soldesDus(?Agence $agence): array
    {
        $qb = $this->createQueryBuilder('i')
            ->join('i.eleve', 'e')->addSelect('e')
            ->join('i.forfait', 'f')->addSelect('f')
            ->leftJoin('i.paiements', 'p')->addSelect('p')
            ->andWhere('i.statut IN (:statuts)')
            ->setParameter('statuts', [StatutInscription::EN_COURS->value, StatutInscription::SUSPENDUE->value]);
        if (null !== $agence) {
            $qb->andWhere('i.agence = :agence')->setParameter('agence', $agence);
        }

        $inscriptions = array_values(array_filter($qb->getQuery()->getResult(), fn (Inscription $i) => $i->getResteAPayer() > 0));
        usort($inscriptions, fn (Inscription $a, Inscription $b) => $b->getResteAPayer() <=> $a->getResteAPayer());

        return $inscriptions;
    }
}
