<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\Paiement;
use App\Enum\ModePaiement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Paiement>
 */
class PaiementRepository extends ServiceEntityRepository
{
    /** Nombre maximum de lignes affichées dans le journal (l'export CSV n'est pas limité). */
    public const MAX_JOURNAL = 500;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Paiement::class);
    }

    /**
     * Paiements de la période (bornes incluses), annulés compris, du plus récent au plus ancien.
     *
     * @return list<Paiement>
     */
    public function journal(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au, ?ModePaiement $mode, ?int $limite = self::MAX_JOURNAL): array
    {
        $qb = $this->qbPeriode($agence, $du, $au, $mode)
            ->join('p.inscription', 'i')->addSelect('i')
            ->join('i.eleve', 'e')->addSelect('e')
            ->join('i.forfait', 'f')->addSelect('f')
            ->join('p.encaissePar', 'u')->addSelect('u')
            ->join('p.agence', 'a')->addSelect('a')
            ->orderBy('p.datePaiement', 'DESC')->addOrderBy('p.id', 'DESC');
        if (null !== $limite) {
            $qb->setMaxResults($limite);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Totaux encaissés de la période par mode, hors paiements annulés.
     *
     * @return array{parMode: array<string, array{nb: int, montant: int}>, nb: int, montant: int, nbAnnules: int}
     */
    public function totaux(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au, ?ModePaiement $mode): array
    {
        $lignes = $this->qbPeriode($agence, $du, $au, $mode)
            ->select('p.mode AS mode, p.annule AS annule, COUNT(p.id) AS nb, COALESCE(SUM(p.montant), 0) AS montant')
            ->groupBy('p.mode, p.annule')
            ->getQuery()->getArrayResult();

        $totaux = ['parMode' => [], 'nb' => 0, 'montant' => 0, 'nbAnnules' => 0];
        foreach ($lignes as $l) {
            if ($l['annule']) {
                $totaux['nbAnnules'] += (int) $l['nb'];
                continue;
            }
            $cle = $l['mode'] instanceof ModePaiement ? $l['mode']->value : (string) $l['mode'];
            $totaux['parMode'][$cle] = ['nb' => (int) $l['nb'], 'montant' => (int) $l['montant']];
            $totaux['nb'] += (int) $l['nb'];
            $totaux['montant'] += (int) $l['montant'];
        }

        return $totaux;
    }

    private function qbPeriode(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au, ?ModePaiement $mode): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.datePaiement >= :du AND p.datePaiement < :fin')
            ->setParameter('du', $du->setTime(0, 0))
            ->setParameter('fin', $au->setTime(0, 0)->modify('+1 day'));
        if (null !== $agence) {
            $qb->andWhere('p.agence = :agence')->setParameter('agence', $agence);
        }
        if (null !== $mode) {
            $qb->andWhere('p.mode = :mode')->setParameter('mode', $mode);
        }

        return $qb;
    }
}
