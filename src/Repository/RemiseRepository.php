<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\Remise;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Remise>
 */
class RemiseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Remise::class);
    }

    /** Remises visibles : globales + celles de l'agence (toutes si $agence = null). */
    public function qbVisibles(?Agence $agence): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')->leftJoin('r.agence', 'a')->addSelect('a')
            ->orderBy('r.active', 'DESC')->addOrderBy('r.libelle', 'ASC');
        if (null !== $agence) {
            $qb->andWhere('r.agence IS NULL OR r.agence = :agence')->setParameter('agence', $agence);
        }

        return $qb;
    }

    /** Remises applicables aujourd'hui pour une agence. */
    public function qbApplicables(?Agence $agence): QueryBuilder
    {
        $aujourdhui = new \DateTimeImmutable('today');

        return $this->qbVisibles($agence)
            ->andWhere('r.active = true')
            ->andWhere('r.dateDebut IS NULL OR r.dateDebut <= :jour')
            ->andWhere('r.dateFin IS NULL OR r.dateFin >= :jour')
            ->setParameter('jour', $aujourdhui);
    }
}
