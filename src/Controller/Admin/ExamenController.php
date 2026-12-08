<?php

namespace App\Controller\Admin;

use App\Entity\Examen;
use App\Entity\Inscription;
use App\Enum\ResultatExamen;
use App\Enum\StatutInscription;
use App\Enum\TypeExamen;
use App\Form\ExamenType;
use App\Repository\ExamenRepository;
use App\Service\AgenceContexte;
use App\Service\Examens;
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
 * Examens du code et de la conduite : inscriptions, résultats, taux de réussite.
 * Secrétaire, gérant, super admin : gèrent. Moniteur : consulte.
 */
#[IsGranted(new Expression("is_granted('ROLE_SECRETAIRE') or is_granted('ROLE_MONITEUR')"))]
class ExamenController extends AbstractController
{
    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
        private readonly Examens $examens,
    ) {
    }

    #[Route('/admin/examens', name: 'admin_examen_index', methods: ['GET'])]
    public function index(Request $request, ExamenRepository $repo): Response
    {
        $agence = $this->contexte->getAgenceFiltre();
        $date = fn (string $cle, string $defaut) => \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString($cle)) ?: new \DateTimeImmutable($defaut);
        $du = $date('du', 'first day of january this year');
        $au = $date('au', 'today');
        if ($du > $au) {
            [$du, $au] = [$au, $du];
        }
        $type = TypeExamen::tryFrom($request->query->getString('type'));
        $resultat = ResultatExamen::tryFrom($request->query->getString('resultat'));

        // Prochains examens regroupés par session (jour, heure, centre, type).
        $sessions = [];
        foreach ($repo->aVenir($agence) as $x) {
            $cle = $x->getDateExamen()->format('Y-m-d H:i').'|'.$x->getCentre().'|'.$x->getType()->value;
            $sessions[$cle] ??= ['date' => $x->getDateExamen(), 'centre' => $x->getCentre(), 'type' => $x->getType(), 'candidats' => []];
            $sessions[$cle]['candidats'][] = $x;
        }

        return $this->render('admin/examen/index.html.twig', [
            'sessions' => $sessions,
            'aSaisir' => $repo->resultatsASaisir($agence),
            'historique' => $repo->historique($agence, $du, $au, $type, $resultat),
            'stats' => $repo->statistiques($agence, $du, $au),
            'du' => $du, 'au' => $au, 'type' => $type, 'resultat' => $resultat,
        ]);
    }

    /** Suppression multiple : seuls les examens dont le résultat n'est pas encore saisi (même règle qu'à l'unité). */
    #[Route('/admin/examens/supprimer', name: 'admin_examen_supprimer_selection', methods: ['POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function supprimerSelection(Request $request, ExamenRepository $repo, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'examens_supprimer');

        $suppression->executer(
            $ids ? $repo->findBy(['id' => $ids]) : [],
            fn (Examen $x) => match (true) {
                !$this->contexte->peutAcceder($x->getInscription()->getAgence()) => 'ils appartiennent à une autre agence',
                ResultatExamen::EN_ATTENTE !== $x->getResultat() => 'leur résultat est déjà saisi',
                default => null,
            },
            fn (Examen $x) => $x->getType()->label().' de '.$x->getInscription()->getEleve()->getNomComplet().' du '.$x->getDateExamen()->format('d/m/Y'),
            'examen(s)',
        );

        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('admin_examen_index'));
    }

    #[Route('/admin/examens/nouveau', name: 'admin_examen_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function new(Request $request, ExamenRepository $repo): Response
    {
        $examen = new Examen();
        $inscription = null;
        if ($id = $request->query->getInt('inscription')) {
            $inscription = $this->em->find(Inscription::class, $id) ?? throw $this->createNotFoundException('Inscription introuvable.');
            $this->contexte->verifierAcces($inscription->getAgence());
            if (StatutInscription::EN_COURS !== $inscription->getStatut()) {
                $this->addFlash('warning', 'On ne peut inscrire à un examen que sur une inscription en cours.');

                return $this->redirectToRoute('admin_eleve_show', ['id' => $inscription->getEleve()->getId(), '_fragment' => 'examens']);
            }
            $examen->setInscription($inscription);
        }
        $examen->setType(TypeExamen::tryFrom($request->query->getString('type')) ?? TypeExamen::CODE);
        $centres = $repo->centres();
        $examen->setCentre($centres[0] ?? null);

        $form = $this->createForm(ExamenType::class, $examen, [
            'agence' => $this->contexte->getAgenceFiltre(),
            'inscription_figee' => null !== $inscription, // depuis la fiche élève : l'élève est déjà choisi
            'date' => new \DateTimeImmutable('+7 days midnight'),
            'heure' => new \DateTimeImmutable('07:30'),
        ]);

        return $this->traiter($request, $form, $examen, 'Inscrire à un examen', $inscription, $centres);
    }

    #[Route('/admin/examens/{id}/modifier', name: 'admin_examen_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function edit(Request $request, Examen $examen, ExamenRepository $repo): Response
    {
        $this->contexte->verifierAcces($examen->getInscription()->getAgence());
        if (ResultatExamen::EN_ATTENTE !== $examen->getResultat()) {
            $this->addFlash('warning', 'Le résultat est saisi : remettez-le « en attente » pour modifier la date ou le centre.');

            return $this->redirectToRoute('admin_eleve_show', ['id' => $examen->getInscription()->getEleve()->getId(), '_fragment' => 'examens']);
        }
        $form = $this->createForm(ExamenType::class, $examen, [
            'agence' => $examen->getInscription()->getAgence(),
            'inscription_figee' => true, 'type_fige' => true,
            'date' => $examen->getDateExamen()->setTime(0, 0),
            'heure' => \DateTimeImmutable::createFromFormat('!H:i', $examen->getDateExamen()->format('H:i')),
        ]);

        return $this->traiter($request, $form, $examen, 'Modifier l\'examen', $examen->getInscription(), $repo->centres());
    }

    #[Route('/admin/examens/{id}/resultat', name: 'admin_examen_resultat', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function resultat(Request $request, Examen $examen): Response
    {
        $this->contexte->verifierAcces($examen->getInscription()->getAgence());
        $this->verifierCsrf($request, $examen);
        $resultat = ResultatExamen::tryFrom($request->request->getString('resultat'));
        if (!$resultat || $resultat === $examen->getResultat()) {
            return $this->redirect($this->retour($request, $examen));
        }
        if (ResultatExamen::EN_ATTENTE !== $resultat && $examen->getDateExamen() > new \DateTimeImmutable()) {
            $this->addFlash('warning', 'L\'examen n\'a pas encore eu lieu : le résultat pourra être saisi à partir du '.$examen->getDateExamen()->format('d/m/Y à H:i').'.');

            return $this->redirect($this->retour($request, $examen));
        }

        $effets = $this->examens->changerResultat($examen, $resultat);
        $this->em->flush();
        $this->addFlash(ResultatExamen::ADMIS === $resultat ? 'success' : 'info', sprintf('%s – examen de %s du %s : %s.',
            $examen->getInscription()->getEleve()->getNomComplet(), mb_strtolower($examen->getType()->label()),
            $examen->getDateExamen()->format('d/m/Y'), mb_strtolower($resultat->label())).($effets ? ' '.implode(' ', $effets) : ''));

        return $this->redirect($this->retour($request, $examen));
    }

    #[Route('/admin/examens/{id}/supprimer', name: 'admin_examen_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function supprimer(Request $request, Examen $examen): Response
    {
        $this->contexte->verifierAcces($examen->getInscription()->getAgence());
        $this->verifierCsrf($request, $examen);
        $retour = $this->retour($request, $examen);
        if (ResultatExamen::EN_ATTENTE !== $examen->getResultat()) {
            $this->addFlash('warning', 'Un examen dont le résultat est saisi ne peut pas être supprimé.');
        } else {
            $eleve = $examen->getInscription()->getEleve();
            $examen->getInscription()->removeExamen($examen);
            $this->em->remove($examen);
            $this->em->flush();
            $this->addFlash('info', 'Inscription à l\'examen supprimée pour '.$eleve->getNomComplet().'.');
        }

        return $this->redirect($retour);
    }

    /** @param list<string> $centres */
    private function traiter(Request $request, FormInterface $form, Examen $examen, string $titre, ?Inscription $inscription, array $centres): Response
    {
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            $date = $form->get('date')->getData();
            $heure = $form->get('heure')->getData();
            if ($date && $heure) {
                $examen->setDateExamen($date->setTime((int) $heure->format('H'), (int) $heure->format('i')));
            }
            if ($examen->getInscription()) {
                $this->contexte->verifierAcces($examen->getInscription()->getAgence());
            }
            foreach ($this->examens->erreurs($examen) as $champ => $message) {
                $form->get($champ)->addError(new FormError($message));
            }

            if ($form->isValid()) {
                $nouveau = null === $examen->getId();
                $examen->getInscription()->addExamen($examen);
                $this->em->persist($examen);
                $this->em->flush();
                $this->addFlash('success', sprintf('%s %s à l\'examen de %s du %s à %s (%s).', $examen->getInscription()->getEleve()->getNomComplet(),
                    $nouveau ? 'inscrit(e)' : ': inscription modifiée', mb_strtolower($examen->getType()->label()),
                    $examen->getDateExamen()->format('d/m/Y'), $examen->getDateExamen()->format('H:i'), $examen->getCentre()));
                foreach ($this->examens->avertissements($examen) as $avertissement) {
                    $this->addFlash('warning', $avertissement);
                }

                return $this->redirectToRoute('admin_eleve_show', ['id' => $examen->getInscription()->getEleve()->getId(), '_fragment' => 'examens']);
            }
        }

        return $this->render('admin/examen/form.html.twig', [
            'form' => $form, 'examen' => $examen, 'titre' => $titre, 'inscription' => $inscription, 'centres' => $centres,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    private function verifierCsrf(Request $request, Examen $examen): void
    {
        if (!$this->isCsrfTokenValid('examen-'.$examen->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }

    /** Retour vers une URL interne transmise par le formulaire, sinon l'onglet Examens de la fiche élève. */
    private function retour(Request $request, Examen $examen): string
    {
        $retour = $request->request->getString('retour');
        if (str_starts_with($retour, '/admin/') && !str_starts_with($retour, '//')) {
            return $retour;
        }

        return $this->generateUrl('admin_eleve_show', ['id' => $examen->getInscription()->getEleve()->getId(), '_fragment' => 'examens']);
    }
}
