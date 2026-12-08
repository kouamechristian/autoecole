<?php

namespace App\Controller\Admin;

use App\Entity\Remise;
use App\Form\RemiseType;
use App\Repository\RemiseRepository;
use App\Service\AgenceContexte;
use App\Service\SuppressionMultiple;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/remises')]
#[IsGranted('ROLE_SECRETAIRE')]
class RemiseController extends AbstractController
{
    public function __construct(private readonly AgenceContexte $contexte)
    {
    }

    #[Route('', name: 'admin_remise_index', methods: ['GET'])]
    public function index(RemiseRepository $repo): Response
    {
        return $this->render('admin/remise/index.html.twig', [
            'remises' => $repo->qbVisibles($this->contexte->getAgenceFiltre())->getQuery()->getResult(),
        ]);
    }

    /** Suppression multiple : une remise déjà appliquée à une inscription est conservée (historique). */
    #[Route('/supprimer', name: 'admin_remise_supprimer', methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function supprimer(Request $request, RemiseRepository $repo, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'remises_supprimer');
        $utilisees = $suppression->utilises('SELECT DISTINCT IDENTITY(i.remiseAppliquee) FROM App\Entity\Inscription i WHERE i.remiseAppliquee IN (:ids)', $ids);

        $suppression->executer(
            $ids ? $repo->findBy(['id' => $ids]) : [],
            fn (Remise $r) => match (true) {
                !$this->contexte->peutModifierReferentiel($r->getAgence()) => 'vous ne pouvez pas les modifier',
                in_array($r->getId(), $utilisees, true) => 'déjà appliquée(s) à des inscriptions, désactivez-les à la place',
                default => null,
            },
            fn (Remise $r) => $r->getLibelle(),
            'remise(s)',
        );

        return $this->redirectToRoute('admin_remise_index');
    }

    #[Route('/nouvelle', name: 'admin_remise_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $remise = (new Remise())->setAgence($this->contexte->getAgenceFiltre());

        return $this->formulaire($request, $em, $remise, 'Nouvelle remise');
    }

    #[Route('/{id}/modifier', name: 'admin_remise_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function edit(Request $request, EntityManagerInterface $em, Remise $remise): Response
    {
        if (!$this->contexte->peutModifierReferentiel($remise->getAgence())) {
            throw $this->createAccessDeniedException('Seul le super administrateur peut modifier une remise globale.');
        }

        return $this->formulaire($request, $em, $remise, 'Modifier la remise');
    }

    private function formulaire(Request $request, EntityManagerInterface $em, Remise $remise, string $titre): Response
    {
        $form = $this->createForm(RemiseType::class, $remise, ['choix_agence' => $this->contexte->estSuperAdmin()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($remise);
            $em->flush();
            $this->addFlash('success', 'Remise « '.$remise->getLibelle().' » enregistrée.');

            return $this->redirectToRoute('admin_remise_index');
        }

        return $this->render('admin/_form_page.html.twig', [
            'form' => $form,
            'titre' => $titre,
            'retour' => $this->generateUrl('admin_remise_index'),
        ]);
    }
}
