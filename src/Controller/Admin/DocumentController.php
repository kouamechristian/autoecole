<?php

namespace App\Controller\Admin;

use App\Entity\Document;
use App\Entity\Utilisateur;
use App\Service\AgenceContexte;
use App\Service\StockageFichiers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/documents')]
#[IsGranted('ROLE_USER')]
class DocumentController extends AbstractController
{
    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly StockageFichiers $stockage,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** Sert le fichier uniquement aux utilisateurs connectés de la même agence. */
    #[Route('/{id}', name: 'admin_document_voir', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function voir(Document $document, Request $request): Response
    {
        $this->contexte->verifierAcces($document->getEleve()->getAgence());
        if (!$this->stockage->existe($document->getFichier())) {
            throw $this->createNotFoundException('Fichier introuvable sur le serveur.');
        }

        $reponse = new BinaryFileResponse($this->stockage->cheminAbsolu($document->getFichier()));
        $reponse->setPrivate();
        $reponse->setContentDisposition(
            $request->query->getBoolean('telecharger') ? ResponseHeaderBag::DISPOSITION_ATTACHMENT : ResponseHeaderBag::DISPOSITION_INLINE,
            $document->getNomOriginal(),
            'document-'.$document->getId().'.'.pathinfo((string) $document->getFichier(), PATHINFO_EXTENSION),
        );

        return $reponse;
    }

    #[Route('/{id}/valider', name: 'admin_document_valider', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function valider(Document $document, Request $request): Response
    {
        $this->contexte->verifierAcces($document->getEleve()->getAgence());
        $this->verifierCsrf('document-'.$document->getId(), $request);

        $valide = !$document->isValide();
        /** @var Utilisateur $u */
        $u = $this->getUser();
        $document->setValide($valide)->setValidePar($valide ? $u : null);
        $this->em->flush();
        $this->addFlash('success', $valide ? 'Document validé.' : 'Validation du document annulée.');

        return $this->redirectToRoute('admin_eleve_show', ['id' => $document->getEleve()->getId(), '_fragment' => 'documents']);
    }

    #[Route('/{id}/supprimer', name: 'admin_document_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function supprimer(Document $document, Request $request): Response
    {
        $eleve = $document->getEleve();
        $this->contexte->verifierAcces($eleve->getAgence());
        $this->verifierCsrf('document-'.$document->getId(), $request);

        $this->stockage->supprimer($document->getFichier());
        $eleve->removeDocument($document);
        $this->em->remove($document);
        $this->em->flush();
        $this->addFlash('success', 'Document supprimé.');

        return $this->redirectToRoute('admin_eleve_show', ['id' => $eleve->getId(), '_fragment' => 'documents']);
    }

    private function verifierCsrf(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }
}
