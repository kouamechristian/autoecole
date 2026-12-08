<?php

namespace App\Controller\Admin;

use App\Entity\Inscription;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\StatutInscription;
use App\Enum\StatutSeance;
use App\Enum\TypeSeance;
use App\Form\SeanceType;
use App\Repository\SeanceRepository;
use App\Repository\UtilisateurRepository;
use App\Service\AgenceContexte;
use App\Service\Planning;
use App\Service\SuppressionMultiple;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Planning des séances de code et de conduite.
 * Secrétaire, gérant, super admin : planifient et modifient. Moniteur : voit son planning et pointe ses séances.
 */
#[IsGranted(new Expression("is_granted('ROLE_SECRETAIRE') or is_granted('ROLE_MONITEUR')"))]
class PlanningController extends AbstractController
{
    /** Séances que l'on peut supprimer (voir supprimer()). */
    public const STATUTS_SUPPRIMABLES = [StatutSeance::PLANIFIEE, StatutSeance::ANNULEE];

    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
        private readonly Planning $planning,
    ) {
    }

    #[Route('/admin/planning', name: 'admin_planning', methods: ['GET'])]
    public function index(Request $request, SeanceRepository $seances, UtilisateurRepository $utilisateurs): Response
    {
        $jour = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString('date')) ?: new \DateTimeImmutable('today');
        $lundi = $jour->modify('monday this week');
        $agence = $this->contexte->getAgenceFiltre();
        $moniteurs = $utilisateurs->moniteurs($agence);

        // Un moniteur (sans droits de secrétariat) ne voit que ses propres séances.
        if ($this->estMoniteurSeul()) {
            $moniteur = $this->utilisateur();
        } else {
            $idMoniteur = $request->query->getInt('moniteur');
            $moniteur = $idMoniteur ? current(array_filter($moniteurs, fn (Utilisateur $u) => $u->getId() === $idMoniteur)) ?: null : null;
        }
        $type = TypeSeance::tryFrom($request->query->getString('type'));

        $parJour = [];
        for ($i = 0; $i < 7; ++$i) {
            $parJour[$lundi->modify("+$i days")->format('Y-m-d')] = [];
        }
        $liste = $seances->periode($agence, $lundi, $lundi->modify('+7 days'), $moniteur, $type);
        foreach ($liste as $s) {
            $parJour[$s->getDebut()->format('Y-m-d')][] = $s;
        }
        // Le dimanche n'est affiché que s'il porte des séances (auto-école fermée par défaut).
        $dimanche = $lundi->modify('+6 days')->format('Y-m-d');
        if (empty($parJour[$dimanche])) {
            unset($parJour[$dimanche]);
        }

        return $this->render('admin/planning/index.html.twig', [
            'lundi' => $lundi,
            'parJour' => $parJour,
            'moniteurs' => $moniteurs,
            'moniteur' => $moniteur,
            'type' => $type,
            'moniteurSeul' => $this->estMoniteurSeul(),
            'totaux' => [
                'seances' => count(array_filter($liste, fn (Seance $s) => StatutSeance::ANNULEE !== $s->getStatut())),
                'heuresConduite' => array_sum(array_map(fn (Seance $s) => TypeSeance::CONDUITE === $s->getType() && StatutSeance::ANNULEE !== $s->getStatut() ? intdiv($s->getDureeMinutes(), 60) : 0, $liste)),
            ],
        ]);
    }

    /**
     * Suppression de séances (une ou plusieurs). Seules les séances planifiées ou annulées peuvent l'être :
     * une séance effectuée a décompté des heures du forfait, une absence est un historique à garder.
     */
    #[Route('/admin/seances/supprimer', name: 'admin_seance_supprimer', methods: ['POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function supprimer(Request $request, SeanceRepository $seances, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'seances_supprimer');

        $suppression->executer(
            $ids ? $seances->findBy(['id' => $ids]) : [],
            fn (Seance $s) => match (true) {
                !$this->contexte->peutAcceder($s->getInscription()->getAgence()) => 'elles appartiennent à une autre agence',
                !in_array($s->getStatut(), self::STATUTS_SUPPRIMABLES, true) => 'elles sont déjà pointées (effectuée ou absence), remettez-les d\'abord à « Planifiée »',
                default => null,
            },
            fn (Seance $s) => sprintf('%s de %s le %s', $s->getType()->label(), $s->getInscription()->getEleve()->getNomComplet(), $s->getDebut()->format('d/m H:i')),
            'séance(s)',
        );

        $retour = $request->request->getString('retour');

        return $this->redirect(str_starts_with($retour, '/admin/') ? $retour : $this->generateUrl('admin_planning'));
    }

    #[Route('/admin/seances/nouvelle', name: 'admin_seance_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function new(Request $request, UtilisateurRepository $utilisateurs): Response
    {
        $seance = new Seance();
        $inscription = null;
        if ($id = $request->query->getInt('inscription')) {
            $inscription = $this->em->find(Inscription::class, $id) ?? throw $this->createNotFoundException('Inscription introuvable.');
            $this->contexte->verifierAcces($inscription->getAgence());
            if (StatutInscription::EN_COURS !== $inscription->getStatut()) {
                $this->addFlash('warning', 'On ne peut planifier des séances que sur une inscription en cours.');

                return $this->redirectToRoute('admin_eleve_show', ['id' => $inscription->getEleve()->getId(), '_fragment' => 'seances']);
            }
            $seance->setInscription($inscription)->setMoniteur($inscription->getMoniteurReferent())
                ->setType($inscription->getHeuresConduiteRestantes() > 0 && $inscription->getHeuresCodeRestantes() <= 0 ? TypeSeance::CONDUITE : TypeSeance::CODE);
        }
        $type = TypeSeance::tryFrom($request->query->getString('type'));
        if ($type) {
            $seance->setType($type);
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString('date')) ?: new \DateTimeImmutable('today');
        $heure = \DateTimeImmutable::createFromFormat('!H:i', $request->query->getString('heure') ?: '08:00') ?: new \DateTimeImmutable('08:00');

        $form = $this->createForm(SeanceType::class, $seance, [
            'agence' => $this->contexte->getAgenceFiltre(),
            'moniteurs' => $utilisateurs->moniteurs($this->contexte->getAgenceFiltre()),
            'date' => $date, 'heure' => $heure,
        ]);

        return $this->traiter($request, $form, $seance, 'Planifier une séance', $inscription);
    }

    #[Route('/admin/seances/{id}/modifier', name: 'admin_seance_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function edit(Request $request, Seance $seance, UtilisateurRepository $utilisateurs): Response
    {
        $this->contexte->verifierAcces($seance->getInscription()->getAgence());
        if (StatutSeance::PLANIFIEE !== $seance->getStatut()) {
            $this->addFlash('warning', 'Seule une séance planifiée peut être modifiée. Remettez-la d\'abord à « Planifiée ».');

            return $this->redirectToRoute('admin_planning', ['date' => $seance->getDebut()->format('Y-m-d')]);
        }
        $form = $this->createForm(SeanceType::class, $seance, [
            'agence' => $seance->getInscription()->getAgence(),
            'moniteurs' => $utilisateurs->moniteurs($seance->getInscription()->getAgence()),
            'inscription_figee' => true,
            'date' => $seance->getDebut()->setTime(0, 0),
            'heure' => \DateTimeImmutable::createFromFormat('!H:i', $seance->getDebut()->format('H:i')),
            'duree' => max(1, intdiv($seance->getDureeMinutes(), 60)),
        ]);

        return $this->traiter($request, $form, $seance, 'Modifier la séance', $seance->getInscription());
    }

    /** Pointage : effectuée, absence, annulée, ou retour à « planifiée ». */
    #[Route('/admin/seances/{id}/statut', name: 'admin_seance_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function statut(Request $request, Seance $seance): Response
    {
        $this->contexte->verifierAcces($seance->getInscription()->getAgence());
        if ($this->estMoniteurSeul() && $seance->getMoniteur() !== $this->utilisateur()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pointer que vos propres séances.');
        }
        if (!$this->isCsrfTokenValid('seance-'.$seance->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
        $statut = StatutSeance::tryFrom($request->request->getString('statut'));
        if ($statut && $statut !== $seance->getStatut()) {
            // Réactiver une séance annulée ne doit pas créer de double réservation.
            if (StatutSeance::ANNULEE === $seance->getStatut() && $conflit = current($this->planning->conflits($seance))) {
                $this->addFlash('danger', 'Impossible de réactiver la séance : '.$conflit);

                return $this->redirect($this->retour($request, $seance));
            }
            $this->planning->changerStatut($seance, $statut);
            $this->em->flush();
            $this->addFlash('success', sprintf('Séance de %s (%s, %s) : %s.', mb_strtolower($seance->getType()->label()),
                $seance->getInscription()->getEleve()->getNomComplet(), $seance->getDebut()->format('d/m H:i'), mb_strtolower($statut->label())));
        }

        return $this->redirect($this->retour($request, $seance));
    }

    private function traiter(Request $request, FormInterface $form, Seance $seance, string $titre, ?Inscription $inscription): Response
    {
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            /** @var \DateTimeImmutable|null $date */
            $date = $form->get('date')->getData();
            /** @var \DateTimeImmutable|null $heure */
            $heure = $form->get('heure')->getData();
            $duree = (int) $form->get('duree')->getData();
            if ($date && $heure && in_array($duree, Planning::DUREES, true)) {
                $debut = $date->setTime((int) $heure->format('H'), (int) $heure->format('i'));
                $seance->setDebut($debut)->setFin($debut->modify("+$duree hours"));
            }
            if ($seance->getInscription()) {
                $this->contexte->verifierAcces($seance->getInscription()->getAgence());
            }
            if (TypeSeance::CONDUITE === $seance->getType() && !$seance->getMoniteur()) {
                $form->get('moniteur')->addError(new FormError('Choisissez le moniteur de la séance de conduite.'));
            }
            foreach ($this->planning->conflits($seance) as $champ => $message) {
                $form->get($champ)->addError(new FormError($message));
            }

            if ($form->isValid()) {
                $nouvelle = null === $seance->getId();
                $seance->getInscription()->addSeance($seance);
                $this->em->persist($seance);
                $this->em->flush();

                $reste = $this->planning->heuresDisponibles($seance->getInscription(), $seance->getType());
                $this->addFlash('success', sprintf('Séance de %s %s pour %s le %s de %s à %s.', mb_strtolower($seance->getType()->label()),
                    $nouvelle ? 'planifiée' : 'modifiée', $seance->getInscription()->getEleve()->getNomComplet(),
                    $seance->getDebut()->format('d/m/Y'), $seance->getDebut()->format('H:i'), $seance->getFin()->format('H:i')));
                if ($reste < 0) {
                    $this->addFlash('warning', sprintf('Le forfait est dépassé de %d h de %s : ces heures sont à facturer en heures supplémentaires.', -$reste, mb_strtolower($seance->getType()->label())));
                }

                return $this->redirectToRoute('admin_planning', ['date' => $seance->getDebut()->format('Y-m-d')]);
            }
        }

        return $this->render('admin/planning/form.html.twig', [
            'form' => $form,
            'seance' => $seance,
            'titre' => $titre,
            'inscription' => $inscription,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    /** Retour vers une URL interne transmise par le formulaire, sinon la semaine de la séance. */
    private function retour(Request $request, Seance $seance): string
    {
        $retour = $request->request->getString('retour');
        if (str_starts_with($retour, '/admin/') && !str_starts_with($retour, '//')) {
            return $retour;
        }

        return $this->generateUrl('admin_planning', ['date' => $seance->getDebut()->format('Y-m-d')]);
    }

    private function estMoniteurSeul(): bool
    {
        return !$this->isGranted('ROLE_SECRETAIRE');
    }

    private function utilisateur(): Utilisateur
    {
        /** @var Utilisateur $u */
        $u = $this->getUser();

        return $u;
    }
}
