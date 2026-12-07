<?php

namespace App\Controller\Admin;

use App\Entity\Forfait;
use App\Form\ForfaitType;
use App\Repository\ForfaitRepository;
use App\Service\AgenceContexte;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/forfaits')]
#[IsGranted('ROLE_SECRETAIRE')]
class ForfaitController extends AbstractController
{
    public function __construct(private readonly AgenceContexte $contexte)
    {
    }

    #[Route('', name: 'admin_forfait_index', methods: ['GET'])]
    public function index(ForfaitRepository $repo): Response
    {
        return $this->render('admin/forfait/index.html.twig', [
            'forfaits' => $repo->qbVisibles($this->contexte->getAgenceFiltre())->getQuery()->getResult(),
        ]);
    }

    #[Route('/nouveau', name: 'admin_forfait_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $forfait = (new Forfait())->setAgence($this->contexte->getAgenceFiltre());

        return $this->formulaire($request, $em, $forfait, 'Nouveau forfait');
    }

    #[Route('/{id}/modifier', name: 'admin_forfait_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function edit(Request $request, EntityManagerInterface $em, Forfait $forfait): Response
    {
        if (!$this->contexte->peutModifierReferentiel($forfait->getAgence())) {
            throw $this->createAccessDeniedException('Seul le super administrateur peut modifier un forfait global.');
        }

        return $this->formulaire($request, $em, $forfait, 'Modifier le forfait');
    }

    private function formulaire(Request $request, EntityManagerInterface $em, Forfait $forfait, string $titre): Response
    {
        $form = $this->createForm(ForfaitType::class, $forfait, ['choix_agence' => $this->contexte->estSuperAdmin()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($forfait);
            $em->flush();
            $this->addFlash('success', 'Forfait « '.$forfait->getLibelle().' » enregistré.');

            return $this->redirectToRoute('admin_forfait_index');
        }

        return $this->render('admin/_form_page.html.twig', [
            'form' => $form,
            'titre' => $titre,
            'retour' => $this->generateUrl('admin_forfait_index'),
        ]);
    }
}
