<?php

namespace App\Controller;

use App\Entity\Forfait;
use App\Enum\ModePaiement;
use App\Enum\TypeDocument;
use App\Repository\AgenceRepository;
use App\Repository\CategoriePermisRepository;
use App\Repository\ForfaitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Site vitrine public : formations et tarifs, parcours, paiement, agences, questions fréquentes.
 */
class VitrineController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function accueil(CategoriePermisRepository $categories, ForfaitRepository $forfaits, AgenceRepository $agences): Response
    {
        // Forfaits actifs de toutes les agences, rangés par catégorie (les forfaits propres à une agence sont signalés).
        $parCategorie = [];
        /** @var Forfait $forfait */
        foreach ($forfaits->qbActifs(null)->getQuery()->getResult() as $forfait) {
            $parCategorie[$forfait->getCategoriePermis()->getId()][] = $forfait;
        }

        return $this->render('public/accueil.html.twig', [
            'categories' => $categories->qbActives()->getQuery()->getResult(),
            'forfaits' => $parCategorie,
            'agences' => $agences->findBy(['actif' => true], ['code' => 'ASC']),
            'modes' => ModePaiement::cases(),
            'pieces' => TypeDocument::requis(),
        ]);
    }
}
