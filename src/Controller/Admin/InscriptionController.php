<?php

namespace App\Controller\Admin;

use App\Entity\Eleve;
use App\Entity\Inscription;
use App\Entity\Utilisateur;
use App\Enum\StatutInscription;
use App\Form\InscriptionType;
use App\Service\AgenceContexte;
use App\Service\PdfGenerateur;
use App\Service\StockageFichiers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class InscriptionController extends AbstractController
{
    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/admin/eleves/{id}/inscription', name: 'admin_inscription_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function new(Request $request, Eleve $eleve): Response
    {
        $this->contexte->verifierAcces($eleve->getAgence());
        $estGerant = $this->isGranted(Utilisateur::ROLE_GERANT);

        $form = $this->createForm(InscriptionType::class, null, [
            'agence' => $eleve->getAgence(),
            'categorie' => $eleve->getCategoriePermis(),
            'remise_a_valider' => !$estGerant,
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Utilisateur $u */
            $u = $this->getUser();
            $inscription = (new Inscription())
                ->setEleve($eleve)
                ->setAgence($eleve->getAgence())
                ->setDateInscription($form->get('dateInscription')->getData())
                ->setCreePar($u)
                ->appliquerForfait($form->get('forfait')->getData(), $form->get('remise')->getData(), $estGerant);
            if ($inscription->getRemise() > 0 && $estGerant) {
                $inscription->setRemiseValideePar($u);
            }
            $this->em->persist($inscription);
            $this->em->flush();

            $this->addFlash('success', 'Inscription enregistrée : '.$inscription->getForfait()->getLibelle().'.');
            if ($inscription->isRemiseEnAttente()) {
                $this->addFlash('warning', 'La remise de '.number_format($inscription->getRemise(), 0, ',', ' ').' FCFA est en attente de validation par le gérant.');
            }

            return $this->redirectToRoute('admin_eleve_show', ['id' => $eleve->getId(), '_fragment' => 'inscriptions']);
        }

        return $this->render('admin/inscription/new.html.twig', ['form' => $form, 'eleve' => $eleve]);
    }

    /** Validation ou refus d'une remise saisie par une secrétaire. */
    #[Route('/admin/inscriptions/{id}/remise/{decision}', name: 'admin_inscription_remise', requirements: ['id' => '\d+', 'decision' => 'valider|refuser'], methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function decisionRemise(Request $request, Inscription $inscription, string $decision): Response
    {
        $this->contexte->verifierAcces($inscription->getAgence());
        if (!$this->isCsrfTokenValid('remise-'.$inscription->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        /** @var Utilisateur $u */
        $u = $this->getUser();
        if ('valider' === $decision) {
            $inscription->setRemiseValidee(true)->setRemiseValideePar($u);
            $this->addFlash('success', 'Remise validée.');
        } else {
            $inscription->setRemise(0)->setRemiseAppliquee(null)->setRemiseValidee(true)->setRemiseValideePar($u);
            $this->addFlash('warning', 'Remise refusée : le prix plein s\'applique.');
        }
        $this->em->flush();

        return $this->redirectToRoute('admin_eleve_show', ['id' => $inscription->getEleve()->getId(), '_fragment' => 'inscriptions']);
    }

    #[Route('/admin/inscriptions/{id}/statut', name: 'admin_inscription_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function statut(Request $request, Inscription $inscription): Response
    {
        $this->contexte->verifierAcces($inscription->getAgence());
        if (!$this->isCsrfTokenValid('inscription-'.$inscription->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
        $statut = StatutInscription::tryFrom($request->request->getString('statut'));
        if ($statut) {
            $inscription->setStatut($statut);
            $this->em->flush();
            $this->addFlash('success', 'Statut de l\'inscription : '.$statut->label().'.');
        }

        return $this->redirectToRoute('admin_eleve_show', ['id' => $inscription->getEleve()->getId(), '_fragment' => 'inscriptions']);
    }

    #[Route('/admin/inscriptions/{id}/fiche-pdf', name: 'admin_inscription_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function pdf(Inscription $inscription, PdfGenerateur $pdf, StockageFichiers $stockage): Response
    {
        $this->contexte->verifierAcces($inscription->getAgence());
        $eleve = $inscription->getEleve();

        return $pdf->reponse('admin/inscription/fiche_pdf.html.twig', [
            'inscription' => $inscription,
            'eleve' => $eleve,
            'agence' => $inscription->getAgence(),
            'photo' => $stockage->dataUri($eleve->getPhoto()),
            'logo' => $stockage->dataUri($inscription->getAgence()->getLogo()),
        ], sprintf('fiche-inscription-%s.pdf', $eleve->getMatricule()));
    }
}
