<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\Prospect;
use App\Enum\SourceProspect;
use App\Enum\StatutProspect;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Prospect>
 */
class ProspectRepository extends ServiceEntityRepository
{
    public const PAR_PAGE = 25;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Prospect::class);
    }

    /** @return Paginator<Prospect> */
    public function rechercher(?Agence $agence, ?string $q, ?StatutProspect $statut, ?SourceProspect $source, bool $rappelsDus, int $page): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.categoriesPermis', 'c')->addSelect('c')
            ->leftJoin('p.forfaits', 'f')->addSelect('f')
            ->join('p.agence', 'a')->addSelect('a')
            ->orderBy('p.createdAt', 'DESC');

        if (null !== $agence) {
            $qb->andWhere('p.agence = :agence')->setParameter('agence', $agence);
        }
        if ($q = trim((string) $q)) {
            $qb->andWhere('p.nom LIKE :q OR p.prenom LIKE :q OR p.telephone LIKE :q OR p.email LIKE :q')
                ->setParameter('q', '%'.addcslashes($q, '%_').'%');
        }
        if (null !== $statut) {
            $qb->andWhere('p.statut = :statut')->setParameter('statut', $statut);
        }
        if (null !== $source) {
            $qb->andWhere('p.source = :source')->setParameter('source', $source);
        }
        if ($rappelsDus) {
            $qb->andWhere('p.dateRappel <= :jour')->andWhere('p.statut NOT IN (:clos)')
                ->setParameter('jour', new \DateTimeImmutable('today'))
                ->setParameter('clos', [StatutProspect::INSCRIT->value, StatutProspect::PERDU->value])
                ->orderBy('p.dateRappel', 'ASC');
        }

        $qb->setFirstResult((max(1, $page) - 1) * self::PAR_PAGE)->setMaxResults(self::PAR_PAGE);

        return new Paginator($qb, fetchJoinCollection: true);
    }

    /** @return array<string, int> nombre de prospects par statut */
    public function compterParStatut(?Agence $agence): array
    {
        $qb = $this->createQueryBuilder('p')->select('p.statut AS statut, COUNT(p.id) AS nb')->groupBy('p.statut');
        if (null !== $agence) {
            $qb->andWhere('p.agence = :agence')->setParameter('agence', $agence);
        }
        $resultat = [];
        foreach ($qb->getQuery()->getArrayResult() as $ligne) {
            $cle = $ligne['statut'] instanceof StatutProspect ? $ligne['statut']->value : (string) $ligne['statut'];
            $resultat[$cle] = (int) $ligne['nb'];
        }

        return $resultat;
    }
}
