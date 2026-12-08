<?php

namespace App\Controller\Admin;

use App\Entity\Agence;
use App\Entity\Eleve;
use App\Entity\Utilisateur;
use App\Form\AgenceType;
use App\Repository\AgenceRepository;
use App\Service\AgenceContexte;
use App\Service\StockageFichiers;
use App\Service\SuppressionMultiple;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Agences : le super admin les crée, modifie et désactive ; le gérant modifie les coordonnées et le logo de la sienne.
 */
#[IsGranted('ROLE_GERANT')]
class AgenceController extends AbstractController
{
    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
        private readonly StockageFichiers $stockage,
    ) {
    }

    #[Route('/admin/agences', name: 'admin_agence_index', methods: ['GET'])]
    public function index(AgenceRepository $agences): Response
    {
        if (!$this->isGranted(Utilisateur::ROLE_SUPER_ADMIN)) {
            return $this->redirectToRoute('admin_agence_edit', ['id' => $this->utilisateur()->getAgence()->getId()]);
        }
        $comptes = $this->compter(Utilisateur::class);
        $eleves = $this->compter(Eleve::class);

        return $this->render('admin/agence/index.html.twig', [
            'agences' => $agences->findBy([], ['code' => 'ASC']),
            'comptes' => $comptes,
            'eleves' => $eleves,
        ]);
    }

    /**
     * Suppression multiple (super admin) : seulement une agence vide (aucun compte, élève, prospect,
     * inscription, paiement, forfait ni remise). Il doit rester au moins une agence active.
     */
    #[Route('/admin/agences/supprimer', name: 'admin_agence_supprimer', methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function supprimer(Request $request, AgenceRepository $agences, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'agences_supprimer');
        $utilisees = [];
        foreach (['Utilisateur', 'Eleve', 'Prospect', 'Inscription', 'Paiement', 'Forfait', 'Remise'] as $entite) {
            array_push($utilisees, ...$suppression->utilises(sprintf('SELECT IDENTITY(x.agence) FROM App\Entity\%s x WHERE x.agence IN (:ids)', $entite), $ids));
        }
        $activesRestantes = $agences->count(['actif' => true]);

        $suppression->executer(
            $ids ? $agences->findBy(['id' => $ids]) : [],
            function (Agence $a) use ($utilisees, &$activesRestantes): ?string {
                if (in_array($a->getId(), $utilisees, true)) {
                    return 'elles contiennent des données (comptes, élèves, prospects…), désactivez-les à la place';
                }
                if ($a->isActif() && $activesRestantes <= 1) {
                    return 'il faut garder au moins une agence active pour le site public';
                }
                if ($a->isActif()) {
                    --$activesRestantes;
                }

                return null;
            },
            fn (Agence $a) => $a->getCode().' – '.$a->getNom(),
            'agence(s)',
            fn (Agence $a) => [$a->getLogo()],
        );

        return $this->redirectToRoute('admin_agence_index');
    }

    #[Route('/admin/agences/nouvelle', name: 'admin_agence_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function new(Request $request): Response
    {
        $agence = new Agence();
        $form = $this->createForm(AgenceType::class, $agence, ['creation' => true]);

        return $this->traiter($request, $form, $agence, 'Nouvelle agence');
    }

    #[Route('/admin/agences/{id}/modifier', name: 'admin_agence_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Agence $agence): Response
    {
        $this->contexte->verifierAcces($agence);
        $form = $this->createForm(AgenceType::class, $agence, ['logo_existant' => null !== $agence->getLogo()]);

        return $this->traiter($request, $form, $agence, $this->isGranted(Utilisateur::ROLE_SUPER_ADMIN) ? 'Modifier l\'agence '.$agence->getCode() : 'Mon agence');
    }

    #[Route('/admin/agences/{id}/actif', name: 'admin_agence_actif', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function actif(Request $request, Agence $agence, AgenceRepository $agences): Response
    {
        if (!$this->isCsrfTokenValid('agence-'.$agence->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
        if ($agence->isActif() && $agences->count(['actif' => true]) <= 1) {
            $this->addFlash('danger', 'Impossible de désactiver la dernière agence active : le site public en a besoin.');
        } else {
            $agence->setActif(!$agence->isActif());
            $this->em->flush();
            $this->addFlash($agence->isActif() ? 'success' : 'warning', $agence->isActif()
                ? 'Agence '.$agence->getCode().' réactivée.'
                : 'Agence '.$agence->getCode().' désactivée : ses comptes ne peuvent plus se connecter et elle n\'apparaît plus sur le site public.');
        }

        return $this->redirectToRoute('admin_agence_index');
    }

    /** Logo de l'agence (aperçu dans le back-office). */
    #[Route('/admin/agences/{id}/logo', name: 'admin_agence_logo', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function logo(Agence $agence): Response
    {
        $this->contexte->verifierAcces($agence);
        if (!$this->stockage->existe($agence->getLogo())) {
            throw $this->createNotFoundException('Pas de logo pour cette agence.');
        }

        return new BinaryFileResponse($this->stockage->cheminAbsolu($agence->getLogo()));
    }

    private function traiter(Request $request, FormInterface $form, Agence $agence, string $titre): Response
    {
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $nouvelle = null === $agence->getId();
            if ($form->has('supprimerLogo') && $form->get('supprimerLogo')->getData()) {
                $this->stockage->supprimer($agence->getLogo());
                $agence->setLogo(null);
            }
            if ($fichier = $form->get('logoFichier')->getData()) {
                $this->stockage->supprimer($agence->getLogo());
                $agence->setLogo($this->stockage->enregistrer($fichier, 'agences'));
            }
            $this->em->persist($agence);
            $this->em->flush();
            $this->addFlash('success', sprintf('Agence %s %s.', $agence->getCode(), $nouvelle ? 'créée' : 'mise à jour'));

            return $this->isGranted(Utilisateur::ROLE_SUPER_ADMIN)
                ? $this->redirectToRoute('admin_agence_index')
                : $this->redirectToRoute('admin_agence_edit', ['id' => $agence->getId()]);
        }

        return $this->render('admin/agence/form.html.twig', ['form' => $form, 'agence' => $agence, 'titre' => $titre],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    /** @return array<int, int> id d'agence => nombre d'entités rattachées */
    private function compter(string $classe): array
    {
        $lignes = $this->em->createQueryBuilder()->select('IDENTITY(x.agence) AS agence, COUNT(x.id) AS nb')
            ->from($classe, 'x')->groupBy('x.agence')->getQuery()->getArrayResult();

        return array_column(array_map(fn (array $l) => ['a' => (int) $l['agence'], 'n' => (int) $l['nb']], $lignes), 'n', 'a');
    }

    private function utilisateur(): Utilisateur
    {
        /** @var Utilisateur $u */
        $u = $this->getUser();

        return $u;
    }
}
