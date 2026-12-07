<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Forfait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Forfait>
 */
class ForfaitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Forfait::class);
    }

    /** Forfaits visibles : globaux + ceux de l'agence (tous si $agence = null). */
    public function qbVisibles(?Agence $agence): QueryBuilder
    {
        $qb = $this->createQueryBuilder('f')
            ->join('f.categoriePermis', 'c')->addSelect('c')
            ->leftJoin('f.agence', 'a')->addSelect('a')
            ->orderBy('c.code', 'ASC')->addOrderBy('f.prix', 'ASC');
        if (null !== $agence) {
            $qb->andWhere('f.agence IS NULL OR f.agence = :agence')->setParameter('agence', $agence);
        }

        return $qb;
    }

    public function qbActifs(?Agence $agence, ?CategoriePermis $categorie = null): QueryBuilder
    {
        $qb = $this->qbVisibles($agence)->andWhere('f.actif = true')->andWhere('c.actif = true');
        if (null !== $categorie) {
            $qb->andWhere('f.categoriePermis = :cat')->setParameter('cat', $categorie);
        }

        return $qb;
    }
}
