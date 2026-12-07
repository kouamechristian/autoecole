<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\Examen;
use App\Enum\ResultatExamen;
use App\Enum\TypeExamen;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Examen>
 */
class ExamenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Examen::class);
    }

    /**
     * Examens à venir (à partir d'aujourd'hui), dans l'ordre chronologique.
     *
     * @return list<Examen>
     */
    public function aVenir(?Agence $agence, ?int $limite = null): array
    {
        $qb = $this->qb($agence)->andWhere('x.dateExamen >= :jour')->setParameter('jour', new \DateTimeImmutable('today'))
            ->orderBy('x.dateExamen', 'ASC')->addOrderBy('e.nom', 'ASC');
        if ($limite) {
            $qb->setMaxResults($limite);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Examens passés dont le résultat n'a pas encore été saisi.
     *
     * @return list<Examen>
     */
    public function resultatsASaisir(?Agence $agence): array
    {
        return $this->qb($agence)
            ->andWhere('x.dateExamen < :maintenant AND x.resultat = :attente')
            ->setParameter('maintenant', new \DateTimeImmutable())->setParameter('attente', ResultatExamen::EN_ATTENTE->value)
            ->orderBy('x.dateExamen', 'ASC')->getQuery()->getResult();
    }

    /**
     * Examens passés d'une période (bornes incluses), filtrables par type et résultat, du plus récent au plus ancien.
     *
     * @return list<Examen>
     */
    public function historique(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au, ?TypeExamen $type, ?ResultatExamen $resultat): array
    {
        $qb = $this->qbPeriode($agence, $du, $au)->orderBy('x.dateExamen', 'DESC')->addOrderBy('e.nom', 'ASC');
        if ($type) {
            $qb->andWhere('x.type = :type')->setParameter('type', $type);
        }
        if ($resultat) {
            $qb->andWhere('x.resultat = :resultat')->setParameter('resultat', $resultat);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Statistiques par type sur une période : présentés (admis + ajournés), admis, absents, taux de réussite.
     *
     * @return array<string, array{presentes: int, admis: int, absents: int, taux: ?float}>
     */
    public function statistiques(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au): array
    {
        $lignes = $this->qbPeriode($agence, $du, $au)
            ->select('x.type AS type, x.resultat AS resultat, COUNT(x.id) AS nb')
            ->groupBy('x.type, x.resultat')->getQuery()->getArrayResult();

        $stats = [];
        foreach (TypeExamen::cases() as $t) {
            $stats[$t->value] = ['presentes' => 0, 'admis' => 0, 'absents' => 0, 'taux' => null];
        }
        foreach ($lignes as $l) {
            $type = $l['type'] instanceof TypeExamen ? $l['type']->value : (string) $l['type'];
            $resultat = $l['resultat'] instanceof ResultatExamen ? $l['resultat'] : ResultatExamen::from((string) $l['resultat']);
            $nb = (int) $l['nb'];
            if (ResultatExamen::ADMIS === $resultat) {
                $stats[$type]['admis'] += $nb;
                $stats[$type]['presentes'] += $nb;
            } elseif (ResultatExamen::AJOURNE === $resultat) {
                $stats[$type]['presentes'] += $nb;
            } elseif (ResultatExamen::ABSENT === $resultat) {
                $stats[$type]['absents'] += $nb;
            }
        }
        foreach ($stats as &$s) {
            $s['taux'] = $s['presentes'] > 0 ? round(100 * $s['admis'] / $s['presentes'], 1) : null;
        }

        return $stats;
    }

    /** @return list<string> centres d'examen déjà saisis (suggestions du formulaire) */
    public function centres(): array
    {
        $lignes = $this->createQueryBuilder('x')->select('DISTINCT x.centre AS centre')
            ->andWhere('x.centre IS NOT NULL')->orderBy('x.centre', 'ASC')->getQuery()->getArrayResult();

        return array_values(array_filter(array_map(fn (array $l) => (string) $l['centre'], $lignes)));
    }

    private function qbPeriode(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au): QueryBuilder
    {
        return $this->qb($agence)
            ->andWhere('x.dateExamen >= :du AND x.dateExamen < :fin')
            ->setParameter('du', $du->setTime(0, 0))->setParameter('fin', $au->setTime(0, 0)->modify('+1 day'));
    }

    private function qb(?Agence $agence): QueryBuilder
    {
        $qb = $this->createQueryBuilder('x')
            ->join('x.inscription', 'i')->addSelect('i')
            ->join('i.eleve', 'e')->addSelect('e')
            ->join('i.forfait', 'f')->addSelect('f');
        if (null !== $agence) {
            $qb->andWhere('i.agence = :agence')->setParameter('agence', $agence);
        }

        return $qb;
    }
}
