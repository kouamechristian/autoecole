<?php

namespace App\Controller\Admin;

use App\Entity\CategoriePermis;
use App\Form\CategoriePermisType;
use App\Repository\CategoriePermisRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted('ROLE_SECRETAIRE')]
class CategoriePermisController extends AbstractController
{
    #[Route('', name: 'admin_categorie_index', methods: ['GET'])]
    public function index(CategoriePermisRepository $repo): Response
    {
        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $repo->findBy([], ['code' => 'ASC']),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_categorie_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        return $this->formulaire($request, $em, new CategoriePermis(), 'Nouvelle catégorie');
    }

    #[Route('/{id}/modifier', name: 'admin_categorie_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function edit(Request $request, EntityManagerInterface $em, CategoriePermis $categorie): Response
    {
        return $this->formulaire($request, $em, $categorie, 'Modifier la catégorie '.$categorie->getCode());
    }

    private function formulaire(Request $request, EntityManagerInterface $em, CategoriePermis $categorie, string $titre): Response
    {
        $form = $this->createForm(CategoriePermisType::class, $categorie);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($categorie);
            $em->flush();
            $this->addFlash('success', 'Catégorie « '.$categorie->getCode().' » enregistrée.');

            return $this->redirectToRoute('admin_categorie_index');
        }

        return $this->render('admin/_form_page.html.twig', [
            'form' => $form,
            'titre' => $titre,
            'retour' => $this->generateUrl('admin_categorie_index'),
        ]);
    }
}
