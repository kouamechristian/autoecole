<?php

namespace App\Controller;

use App\Entity\CompteCandidat;
use App\Entity\Prospect;
use App\Enum\SourceProspect;
use App\Enum\StatutProspect;
use App\Form\PreinscriptionType;
use App\Repository\CategoriePermisRepository;
use App\Repository\CompteCandidatRepository;
use App\Repository\ForfaitRepository;
use App\Service\AgenceContexte;
use App\Service\ConnexionCandidat;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Préinscription publique (sans connexion) : crée un prospect « site » dans l'agence par défaut,
 * avec son accès à « Mon espace » (téléphone + mot de passe choisi), puis connecte l'inscrit.
 */
class PreinscriptionController extends AbstractController
{
    #[Route('/preinscription', name: 'app_preinscription', methods: ['GET', 'POST'])]
    public function index(Request $request, AgenceContexte $contexte, EntityManagerInterface $em, LoggerInterface $logger, ForfaitRepository $forfaits, CategoriePermisRepository $categories, CompteCandidatRepository $comptes, ConnexionCandidat $connexion): Response
    {
        $agence = $contexte->getAgenceDefaut();
        $prospect = (new Prospect())->setAgence($agence)->setSource(SourceProspect::SITE)->setStatut(StatutProspect::NOUVEAU);

        // Lien « Choisir cette formule » du site vitrine : pré-sélection du forfait (ou de la catégorie) proposé.
        if ($request->isMethod('GET')) {
            if ($id = $request->query->getInt('forfait')) {
                $forfait = $forfaits->qbActifs($agence)->andWhere('f.id = :id')->setParameter('id', $id)->getQuery()->getOneOrNullResult();
                $prospect->addForfait($forfait);
            } elseif ($code = $request->query->getString('categorie')) {
                $prospect->addCategoriePermis($categories->findOneBy(['code' => $code, 'actif' => true]));
            }
        }

        $form = $this->createForm(PreinscriptionType::class, $prospect, ['agence' => $agence]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            // Pot de miel rempli : on fait comme si tout allait bien, sans rien enregistrer.
            if ('' !== trim((string) $form->get(PreinscriptionType::CHAMP_PIEGE)->getData())) {
                $logger->notice('Préinscription ignorée (pot de miel rempli).', ['ip' => $request->getClientIp()]);

                return $this->redirectToRoute('app_preinscription_merci');
            }

            // Un numéro = un espace : on invite à se connecter plutôt que de créer un doublon.
            $telephone = CompteCandidat::normaliserTelephone($prospect->getTelephone());
            if (strlen($telephone) < 8) {
                $form->get('telephone')->addError(new FormError('Indiquez un numéro de téléphone valide : il servira à vous connecter à votre espace.'));
            } elseif ($comptes->findOneBy(['telephone' => $telephone])) {
                $form->get('telephone')->addError(new FormError('Ce numéro a déjà un espace en ligne : connectez-vous à « Mon espace » pour suivre votre dossier.'));
            }

            if ($form->isValid()) {
                $prospect->ajouterNote('Préinscription en ligne.'.(($m = trim((string) $form->get('message')->getData())) ? ' Message : '.$m : ''));
                $compte = $connexion->creerCompte($prospect, (string) $form->get('motDePasse')->getData());
                $em->persist($prospect);
                $em->persist($compte);
                $em->flush();

                $connexion->connecter($request, $compte);
                $em->flush();
                $this->addFlash('success', sprintf('Merci %s ! Votre demande est enregistrée. Suivez ici votre dossier : l\'agence vous contactera très bientôt.', $prospect->getPrenom()));

                return $this->redirectToRoute('espace_accueil');
            }
        }

        return $this->render('public/preinscription.html.twig', ['form' => $form, 'agence' => $agence]);
    }

    #[Route('/preinscription/merci', name: 'app_preinscription_merci', methods: ['GET'])]
    public function merci(Request $request, AgenceContexte $contexte): Response
    {
        return $this->render('public/merci.html.twig', [
            'prenom' => $request->getSession()->remove('preinscription_prenom'),
            'agence' => $contexte->getAgenceDefaut(),
        ]);
    }
}
