<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\Eleve;
use App\Enum\StatutParcours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Eleve>
 */
class EleveRepository extends ServiceEntityRepository
{
    public const PAR_PAGE = 20;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Eleve::class);
    }

    /**
     * Recherche paginée (nom, prénoms, matricule, téléphone) avec filtre de statut.
     *
     * @return Paginator<Eleve>
     */
    public function rechercher(?Agence $agence, ?string $q, ?StatutParcours $statut, int $page): Paginator
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.categoriePermis', 'c')->addSelect('c')
            ->join('e.agence', 'a')->addSelect('a')
            ->orderBy('e.createdAt', 'DESC');

        if (null !== $agence) {
            $qb->andWhere('e.agence = :agence')->setParameter('agence', $agence);
        }
        if ($q = trim((string) $q)) {
            $qb->andWhere('e.nom LIKE :q OR e.prenom LIKE :q OR e.matricule LIKE :q OR e.telephone LIKE :q OR CONCAT(e.nom, \' \', e.prenom) LIKE :q')
                ->setParameter('q', '%'.addcslashes($q, '%_').'%');
        }
        if (null !== $statut) {
            $qb->andWhere('e.statutParcours = :statut')->setParameter('statut', $statut);
        }

        $qb->setFirstResult((max(1, $page) - 1) * self::PAR_PAGE)->setMaxResults(self::PAR_PAGE);

        return new Paginator($qb, fetchJoinCollection: false);
    }
}
