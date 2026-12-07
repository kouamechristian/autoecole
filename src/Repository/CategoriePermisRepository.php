<?php

namespace App\Repository;

use App\Entity\CategoriePermis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CategoriePermis>
 */
class CategoriePermisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CategoriePermis::class);
    }

    public function qbActives(): QueryBuilder
    {
        return $this->createQueryBuilder('c')->andWhere('c.actif = true')->orderBy('c.code', 'ASC');
    }
}
