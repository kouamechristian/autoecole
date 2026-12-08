<?php

namespace App\Controller\Admin;

use App\Entity\CategoriePermis;
use App\Form\CategoriePermisType;
use App\Repository\CategoriePermisRepository;
use App\Service\SuppressionMultiple;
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

    /**
     * Suppression multiple (super admin : la catégorie est commune à toutes les agences).
     * Refusée si un forfait ou un élève l'utilise ; les souhaits des prospects sont effacés en cascade.
     */
    #[Route('/supprimer', name: 'admin_categorie_supprimer', methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function supprimer(Request $request, CategoriePermisRepository $repo, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'categories_supprimer');
        $avecForfait = $suppression->utilises('SELECT DISTINCT IDENTITY(f.categoriePermis) FROM App\Entity\Forfait f WHERE f.categoriePermis IN (:ids)', $ids);
        $avecEleve = $suppression->utilises('SELECT DISTINCT IDENTITY(e.categoriePermis) FROM App\Entity\Eleve e WHERE e.categoriePermis IN (:ids)', $ids);

        $suppression->executer(
            $ids ? $repo->findBy(['id' => $ids]) : [],
            fn (CategoriePermis $c) => match (true) {
                in_array($c->getId(), $avecForfait, true) => 'des forfaits les utilisent, supprimez-les d\'abord ou passez la catégorie « Inactive »',
                in_array($c->getId(), $avecEleve, true) => 'des élèves les utilisent, passez la catégorie « Inactive » à la place',
                default => null,
            },
            fn (CategoriePermis $c) => 'Permis '.$c->getCode(),
            'catégorie(s)',
        );

        return $this->redirectToRoute('admin_categorie_index');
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
