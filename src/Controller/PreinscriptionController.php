<?php

namespace App\Controller;

use App\Entity\Prospect;
use App\Enum\SourceProspect;
use App\Enum\StatutProspect;
use App\Form\PreinscriptionType;
use App\Repository\CategoriePermisRepository;
use App\Repository\ForfaitRepository;
use App\Service\AgenceContexte;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Préinscription publique (sans connexion) : crée un prospect « site » dans l'agence par défaut.
 */
class PreinscriptionController extends AbstractController
{
    #[Route('/preinscription', name: 'app_preinscription', methods: ['GET', 'POST'])]
    public function index(Request $request, AgenceContexte $contexte, EntityManagerInterface $em, LoggerInterface $logger, ForfaitRepository $forfaits, CategoriePermisRepository $categories): Response
    {
        $agence = $contexte->getAgenceDefaut();
        $prospect = (new Prospect())->setAgence($agence)->setSource(SourceProspect::SITE)->setStatut(StatutProspect::NOUVEAU);

        // Lien « Choisir cette formule » du site vitrine : pré-sélection du forfait (ou de la catégorie) proposé.
        if ($request->isMethod('GET')) {
            if ($id = $request->query->getInt('forfait')) {
                $forfait = $forfaits->qbActifs($agence)->andWhere('f.id = :id')->setParameter('id', $id)->getQuery()->getOneOrNullResult();
                $prospect->setForfait($forfait)->setCategoriePermis($forfait?->getCategoriePermis());
            } elseif ($code = $request->query->getString('categorie')) {
                $prospect->setCategoriePermis($categories->findOneBy(['code' => $code, 'actif' => true]));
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

            if ($form->isValid()) {
                if ($prospect->getForfait() && !$prospect->getCategoriePermis()) {
                    $prospect->setCategoriePermis($prospect->getForfait()->getCategoriePermis());
                }
                $prospect->ajouterNote('Préinscription en ligne.'.(($m = trim((string) $form->get('message')->getData())) ? ' Message : '.$m : ''));
                $em->persist($prospect);
                $em->flush();

                $request->getSession()->set('preinscription_prenom', $prospect->getPrenom());

                return $this->redirectToRoute('app_preinscription_merci');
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
