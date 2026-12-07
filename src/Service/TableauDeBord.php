<?php

namespace App\Service;

use App\Entity\Agence;
use App\Entity\Document;
use App\Entity\Eleve;
use App\Entity\Inscription;
use App\Entity\Paiement;
use App\Entity\Prospect;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\StatutParcours;
use App\Enum\StatutProspect;
use App\Enum\StatutSeance;
use App\Enum\TypeDocument;
use App\Repository\ExamenRepository;
use App\Repository\InscriptionRepository;
use App\Repository\SeanceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Indicateurs et listes du tableau de bord, limités à l'agence de l'utilisateur
 * (toutes les agences pour le super admin : $agence = null).
 */
class TableauDeBord
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InscriptionRepository $inscriptions,
        private readonly SeanceRepository $seances,
        private readonly ExamenRepository $examens,
    ) {
    }

    /** Élèves en cours de formation (ni permis obtenu, ni abandon). */
    public function elevesEnFormation(?Agence $agence): int
    {
        return $this->compter(Eleve::class, 'e', $agence, fn (QueryBuilder $qb) => $qb
            ->andWhere('e.statutParcours NOT IN (:fini)')
            ->setParameter('fini', [StatutParcours::PERMIS_OBTENU->value, StatutParcours::ABANDON->value]));
    }

    public function permisObtenus(?Agence $agence): int
    {
        return $this->compter(Eleve::class, 'e', $agence, fn (QueryBuilder $qb) => $qb
            ->andWhere('e.statutParcours = :ok')->setParameter('ok', StatutParcours::PERMIS_OBTENU->value));
    }

    public function prospectsNouveaux(?Agence $agence): int
    {
        return $this->compter(Prospect::class, 'p', $agence, fn (QueryBuilder $qb) => $qb
            ->andWhere('p.statut = :s')->setParameter('s', StatutProspect::NOUVEAU->value));
    }

    /** Prospects à rappeler aujourd'hui ou en retard (ni inscrits, ni perdus). */
    public function rappelsDus(?Agence $agence): int
    {
        return $this->compter(Prospect::class, 'p', $agence, fn (QueryBuilder $qb) => $this->filtreRappels($qb));
    }

    /** Somme encaissée (hors annulés) entre deux dates incluses. */
    public function encaisse(?Agence $agence, \DateTimeImmutable $du, \DateTimeImmutable $au): int
    {
        $qb = $this->em->createQueryBuilder()->select('COALESCE(SUM(p.montant), 0)')->from(Paiement::class, 'p')
            ->andWhere('p.annule = false')
            ->andWhere('p.datePaiement >= :du AND p.datePaiement < :fin')
            ->setParameter('du', $du->setTime(0, 0))->setParameter('fin', $au->setTime(0, 0)->modify('+1 day'));
        $this->filtreAgence($qb, 'p', $agence);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @return array{nb: int, montant: int} inscriptions en cours ou suspendues avec un reste à payer */
    public function impayes(?Agence $agence): array
    {
        $soldes = $this->inscriptions->soldesDus($agence);

        return ['nb' => count($soldes), 'montant' => array_sum(array_map(fn (Inscription $i) => $i->getResteAPayer(), $soldes))];
    }

    /** @return list<Inscription> remises saisies par une secrétaire, en attente du gérant */
    public function remisesAValider(?Agence $agence, int $limite = 5): array
    {
        $qb = $this->em->createQueryBuilder()->select('i', 'e')->from(Inscription::class, 'i')->join('i.eleve', 'e')
            ->andWhere('i.remise > 0 AND i.remiseValidee = false')->orderBy('i.createdAt', 'ASC')->setMaxResults($limite);
        $this->filtreAgence($qb, 'i', $agence);

        return $qb->getQuery()->getResult();
    }

    /** @return list<Eleve> élèves ayant déposé une pièce obligatoire pas encore validée */
    public function piecesAValider(?Agence $agence, int $limite = 5): array
    {
        $qb = $this->em->createQueryBuilder()->select('DISTINCT e')->from(Eleve::class, 'e')
            ->join(Document::class, 'd', 'WITH', 'd.eleve = e')
            ->andWhere('d.valide = false AND d.type IN (:requis)')
            ->setParameter('requis', array_map(fn (TypeDocument $t) => $t->value, TypeDocument::requis()))
            ->setMaxResults($limite);
        $this->filtreAgence($qb, 'e', $agence);

        return $qb->getQuery()->getResult();
    }

    /** @return list<Prospect> rappels dus, les plus anciens d'abord */
    public function prospectsARappeler(?Agence $agence, int $limite = 5): array
    {
        $qb = $this->em->createQueryBuilder()->select('p')->from(Prospect::class, 'p')
            ->orderBy('p.dateRappel', 'ASC')->setMaxResults($limite);
        $this->filtreRappels($qb);
        $this->filtreAgence($qb, 'p', $agence);

        return $qb->getQuery()->getResult();
    }

    /** @return list<Prospect> */
    public function derniersProspects(?Agence $agence, int $limite = 5): array
    {
        $qb = $this->em->createQueryBuilder()->select('p')->from(Prospect::class, 'p')
            ->orderBy('p.createdAt', 'DESC')->setMaxResults($limite);
        $this->filtreAgence($qb, 'p', $agence);

        return $qb->getQuery()->getResult();
    }

    /** @return list<Paiement> derniers encaissements, annulés compris */
    public function derniersPaiements(?Agence $agence, int $limite = 6): array
    {
        $qb = $this->em->createQueryBuilder()->select('p', 'i', 'e')->from(Paiement::class, 'p')
            ->join('p.inscription', 'i')->join('i.eleve', 'e')
            ->orderBy('p.datePaiement', 'DESC')->addOrderBy('p.id', 'DESC')->setMaxResults($limite);
        $this->filtreAgence($qb, 'p', $agence);

        return $qb->getQuery()->getResult();
    }

    /** @return list<Seance> séances du jour (annulées exclues), du moniteur si précisé */
    public function seancesDuJour(?Agence $agence, ?Utilisateur $moniteur = null): array
    {
        $jour = new \DateTimeImmutable('today');
        $seances = $this->seances->periode($agence, $jour, $jour->modify('+1 day'), $moniteur);

        return array_values(array_filter($seances, fn (Seance $s) => StatutSeance::ANNULEE !== $s->getStatut()));
    }

    /** @return list<\App\Entity\Examen> examens passés dont le résultat reste à saisir */
    public function examensASaisir(?Agence $agence): array
    {
        return $this->examens->resultatsASaisir($agence);
    }

    /** @return list<\App\Entity\Examen> prochains examens */
    public function prochainsExamens(?Agence $agence, int $limite = 6): array
    {
        return $this->examens->aVenir($agence, $limite);
    }

    /** @return list<Eleve> */
    public function derniersEleves(?Agence $agence, int $limite = 5): array
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from(Eleve::class, 'e')
            ->orderBy('e.createdAt', 'DESC')->setMaxResults($limite);
        $this->filtreAgence($qb, 'e', $agence);

        return $qb->getQuery()->getResult();
    }

    /** @param callable(QueryBuilder): mixed $filtre */
    private function compter(string $classe, string $alias, ?Agence $agence, callable $filtre): int
    {
        $qb = $this->em->createQueryBuilder()->select("COUNT($alias.id)")->from($classe, $alias);
        $filtre($qb);
        $this->filtreAgence($qb, $alias, $agence);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function filtreRappels(QueryBuilder $qb): QueryBuilder
    {
        return $qb->andWhere('p.dateRappel <= :jour AND p.statut NOT IN (:clos)')
            ->setParameter('jour', new \DateTimeImmutable('today'))
            ->setParameter('clos', [StatutProspect::INSCRIT->value, StatutProspect::PERDU->value]);
    }

    private function filtreAgence(QueryBuilder $qb, string $alias, ?Agence $agence): void
    {
        if (null !== $agence) {
            $qb->andWhere("$alias.agence = :agence")->setParameter('agence', $agence);
        }
    }
}
