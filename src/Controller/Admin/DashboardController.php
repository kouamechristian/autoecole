<?php

namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use App\Service\AgenceContexte;
use App\Service\TableauDeBord;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class DashboardController extends AbstractController
{
    /** Tableau de bord : chiffres clés et tâches du jour, selon le rôle de l'utilisateur. */
    #[Route('/admin', name: 'app_admin')]
    public function index(AgenceContexte $contexte, TableauDeBord $tdb): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();
        $agence = $contexte->getAgenceFiltre();
        $accueil = $this->isGranted('ROLE_SECRETAIRE');
        $caisse = $accueil || $this->isGranted('ROLE_COMPTABLE');
        $gerant = $this->isGranted('ROLE_GERANT');
        $planning = $accueil || $this->isGranted('ROLE_MONITEUR');
        $moniteurSeul = $planning && !$accueil;
        $aujourdhui = new \DateTimeImmutable('today');

        return $this->render('admin/dashboard.html.twig', [
            'utilisateur' => $utilisateur,
            'accueil' => $accueil,
            'caisse' => $caisse,
            'gerant' => $gerant,
            'elevesEnFormation' => $tdb->elevesEnFormation($agence),
            'permisObtenus' => $tdb->permisObtenus($agence),
            'prospectsNouveaux' => $accueil ? $tdb->prospectsNouveaux($agence) : 0,
            'rappelsDus' => $accueil ? $tdb->rappelsDus($agence) : 0,
            'encaisseJour' => $caisse ? $tdb->encaisse($agence, $aujourdhui, $aujourdhui) : 0,
            'encaisseMois' => $caisse ? $tdb->encaisse($agence, $aujourdhui->modify('first day of this month'), $aujourdhui) : 0,
            'impayes' => $caisse ? $tdb->impayes($agence) : ['nb' => 0, 'montant' => 0],
            'aRappeler' => $accueil ? $tdb->prospectsARappeler($agence) : [],
            'remisesAValider' => $gerant ? $tdb->remisesAValider($agence) : [],
            'piecesAValider' => $accueil ? $tdb->piecesAValider($agence) : [],
            'derniersPaiements' => $caisse ? $tdb->derniersPaiements($agence) : [],
            'derniersProspects' => $accueil ? $tdb->derniersProspects($agence) : [],
            'derniersEleves' => $tdb->derniersEleves($agence),
            'planning' => $planning,
            'moniteurSeul' => $moniteurSeul,
            'examensASaisir' => $accueil ? $tdb->examensASaisir($agence) : [],
            'prochainsExamens' => $planning ? $tdb->prochainsExamens($agence) : [],
            'seancesDuJour' => $planning ? $tdb->seancesDuJour($agence, $moniteurSeul ? $utilisateur : null) : [],
        ]);
    }
}
