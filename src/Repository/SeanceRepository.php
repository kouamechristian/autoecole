<?php

namespace App\Repository;

use App\Entity\Agence;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\StatutSeance;
use App\Enum\TypeSeance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Seance>
 */
class SeanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Seance::class);
    }

    /**
     * Séances qui commencent entre deux instants (début inclus, fin exclue), dans l'ordre chronologique.
     *
     * @return list<Seance>
     */
    public function periode(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au, ?Utilisateur $moniteur = null, ?TypeSeance $type = null): array
    {
        $qb = $this->qbAvecEleve($agence)
            ->andWhere('s.debut >= :du AND s.debut < :au')->setParameter('du', $du)->setParameter('au', $au)
            ->orderBy('s.debut', 'ASC')->addOrderBy('e.nom', 'ASC');
        if (null !== $moniteur) {
            $qb->andWhere('s.moniteur = :moniteur')->setParameter('moniteur', $moniteur);
        }
        if (null !== $type) {
            $qb->andWhere('s.type = :type')->setParameter('type', $type);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Séances non annulées qui chevauchent le créneau [debut, fin[, hors la séance $exclue.
     * Filtre facultatif : même moniteur, même élève, même véhicule.
     *
     * @return list<Seance>
     */
    public function chevauchements(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?int $exclue, array $criteres): array
    {
        $qb = $this->qbAvecEleve(null)
            ->andWhere('s.statut != :annulee')->setParameter('annulee', StatutSeance::ANNULEE->value)
            ->andWhere('s.debut < :fin AND s.fin > :debut')->setParameter('debut', $debut)->setParameter('fin', $fin);
        if ($exclue) {
            $qb->andWhere('s.id != :exclue')->setParameter('exclue', $exclue);
        }
        if (isset($criteres['moniteur'])) {
            $qb->andWhere('s.moniteur = :moniteur AND s.type = :conduite')
                ->setParameter('moniteur', $criteres['moniteur'])->setParameter('conduite', TypeSeance::CONDUITE->value);
        }
        if (isset($criteres['eleve'])) {
            $qb->andWhere('i.eleve = :eleve')->setParameter('eleve', $criteres['eleve']);
        }
        if (isset($criteres['vehicule'])) {
            $qb->andWhere('LOWER(s.vehicule) = :vehicule')->setParameter('vehicule', mb_strtolower($criteres['vehicule']));
        }

        return $qb->getQuery()->getResult();
    }

    private function qbAvecEleve(?Agence $agence): QueryBuilder
    {
        $qb = $this->createQueryBuilder('s')
            ->join('s.inscription', 'i')->addSelect('i')
            ->join('i.eleve', 'e')->addSelect('e')
            ->leftJoin('s.moniteur', 'm')->addSelect('m');
        if (null !== $agence) {
            $qb->andWhere('i.agence = :agence')->setParameter('agence', $agence);
        }

        return $qb;
    }
}
