<?php

namespace App\Controller;

use App\Entity\CategoriePermis;
use App\Entity\Forfait;
use App\Enum\ModePaiement;
use App\Enum\TypeDocument;
use App\Repository\CategoriePermisRepository;
use App\Repository\ForfaitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Site vitrine public, en plusieurs pages : accueil, formations et tarifs, parcours, questions, contact.
 * Les agences actives sont fournies à tous les gabarits par la fonction Twig agences_actives().
 */
class VitrineController extends AbstractController
{
    public function __construct(
        private readonly CategoriePermisRepository $categories,
        private readonly ForfaitRepository $forfaits,
    ) {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function accueil(): Response
    {
        return $this->render('public/accueil.html.twig', $this->catalogue());
    }

    #[Route('/formations', name: 'app_formations', methods: ['GET'])]
    public function formations(): Response
    {
        return $this->render('public/formations.html.twig', $this->catalogue() + ['modes' => ModePaiement::cases()]);
    }

    #[Route('/parcours', name: 'app_parcours', methods: ['GET'])]
    public function parcours(): Response
    {
        return $this->render('public/parcours.html.twig', ['pieces' => TypeDocument::requis()]);
    }

    #[Route('/questions', name: 'app_questions', methods: ['GET'])]
    public function questions(): Response
    {
        return $this->render('public/questions.html.twig', $this->catalogue() + [
            'modes' => ModePaiement::cases(),
            'pieces' => TypeDocument::requis(),
        ]);
    }

    #[Route('/contact', name: 'app_contact', methods: ['GET'])]
    public function contact(): Response
    {
        return $this->render('public/contact.html.twig');
    }

    /**
     * Catégories actives et forfaits actifs de toutes les agences, rangés par catégorie.
     *
     * @return array{categories: list<CategoriePermis>, forfaits: array<int, list<Forfait>>}
     */
    private function catalogue(): array
    {
        $parCategorie = [];
        /** @var Forfait $forfait */
        foreach ($this->forfaits->qbActifs(null)->getQuery()->getResult() as $forfait) {
            $parCategorie[$forfait->getCategoriePermis()->getId()][] = $forfait;
        }

        return [
            'categories' => $this->categories->qbActives()->getQuery()->getResult(),
            'forfaits' => $parCategorie,
        ];
    }
}
