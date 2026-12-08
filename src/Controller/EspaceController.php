<?php

namespace App\Controller;

use App\Entity\CompteCandidat;
use App\Entity\Document;
use App\Entity\Examen;
use App\Entity\Paiement;
use App\Entity\Seance;
use App\Enum\StatutSeance;
use App\Enum\TypeDocument;
use App\Form\DocumentType;
use App\Form\MotDePasseType;
use App\Service\PdfGenerateur;
use App\Service\StockageFichiers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * « Mon espace » : l'inscrit en ligne suit sa demande, dépose ses pièces, voit ses paiements,
 * ses séances et ses examens. Il ne voit que ses propres données (celles de son prospect et de
 * l'élève créé à partir de celui-ci).
 */
class EspaceController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StockageFichiers $stockage,
    ) {
    }

    #[Route('/espace/connexion', name: 'espace_connexion', methods: ['GET', 'POST'])]
    public function connexion(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() instanceof CompteCandidat) {
            return $this->redirectToRoute('espace_accueil');
        }

        return $this->render('espace/connexion.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/espace/deconnexion', name: 'espace_deconnexion', methods: ['GET'])]
    public function deconnexion(): never
    {
        throw new \LogicException('Intercepté par le pare-feu « espace ».');
    }

    #[Route('/espace', name: 'espace_accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        $compte = $this->compte();
        $eleve = $compte->getEleve();
        $inscriptions = $eleve ? $eleve->getInscriptions()->toArray() : [];
        usort($inscriptions, fn ($a, $b) => $b->getDateInscription() <=> $a->getDateInscription());

        $maintenant = new \DateTimeImmutable();
        $seances = [];
        $examens = [];
        $paiements = [];
        foreach ($inscriptions as $inscription) {
            foreach ($inscription->getSeances() as $s) {
                if (StatutSeance::PLANIFIEE === $s->getStatut() && $s->getFin() >= $maintenant) {
                    $seances[] = $s;
                }
            }
            array_push($examens, ...$inscription->getExamens()->toArray());
            array_push($paiements, ...$inscription->getPaiements()->filter(fn (Paiement $p) => !$p->isAnnule())->toArray());
        }
        usort($seances, fn (Seance $a, Seance $b) => $a->getDebut() <=> $b->getDebut());
        usort($examens, fn (Examen $a, Examen $b) => $b->getDateExamen() <=> $a->getDateExamen());
        usort($paiements, fn (Paiement $a, Paiement $b) => $b->getDatePaiement() <=> $a->getDatePaiement());

        return $this->render('espace/accueil.html.twig', [
            'compte' => $compte,
            'prospect' => $compte->getProspect(),
            'eleve' => $eleve,
            'inscriptions' => $inscriptions,
            'seances' => $seances,
            'examens' => $examens,
            'paiements' => $paiements,
            'pieces' => $this->etatPieces($this->documentsDe($compte)),
        ]);
    }

    #[Route('/espace/documents', name: 'espace_documents', methods: ['GET', 'POST'])]
    public function documents(Request $request): Response
    {
        $compte = $this->compte();
        $prospect = $compte->getProspect();
        $eleve = $compte->getEleve();

        $document = (new Document())->setProspect($prospect)->setDeposeEnLigne(true);
        $form = $this->createForm(DocumentType::class, $document);
        $form->remove('dateDocument');
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $fichier = $form->get('fichierUpload')->getData();
            $eleve?->addDocument($document);
            $document
                ->setFichier($this->stockage->enregistrer($fichier, $eleve ? 'eleves/'.$eleve->getId() : 'prospects/'.$prospect->getId()))
                ->setNomOriginal($fichier->getClientOriginalName())
                ->setMimeType($fichier->getClientMimeType());
            $this->em->persist($document);
            $prospect->ajouterNote(sprintf('Pièce déposée en ligne : %s.', $document->getType()->label()));
            $this->em->flush();
            $this->addFlash('success', sprintf('« %s » bien reçu. L\'agence le vérifiera.', $document->getType()->label()));

            return $this->redirectToRoute('espace_documents');
        }

        $documents = $this->documentsDe($compte);

        return $this->render('espace/documents.html.twig', [
            'form' => $form,
            'documents' => $documents,
            'pieces' => $this->etatPieces($documents),
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/espace/documents/{id}', name: 'espace_document_voir', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function voirDocument(Document $document): Response
    {
        $this->verifierDocument($document);
        if (!$this->stockage->existe($document->getFichier())) {
            throw $this->createNotFoundException('Fichier introuvable.');
        }
        $reponse = new BinaryFileResponse($this->stockage->cheminAbsolu($document->getFichier()));
        $reponse->setPrivate();
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $document->getNomOriginal(),
            'document-'.$document->getId().'.'.pathinfo((string) $document->getFichier(), PATHINFO_EXTENSION));

        return $reponse;
    }

    /** L'inscrit peut retirer une pièce qu'il a déposée tant que l'agence ne l'a pas validée. */
    #[Route('/espace/documents/{id}/supprimer', name: 'espace_document_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimerDocument(Request $request, Document $document): Response
    {
        $this->verifierDocument($document);
        if (!$this->isCsrfTokenValid('espace-document-'.$document->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
        if ($document->isValide() || !$document->isDeposeEnLigne()) {
            $this->addFlash('warning', 'Cette pièce a été validée ou ajoutée par l\'agence : contactez-la pour la modifier.');
        } else {
            $fichier = $document->getFichier();
            $document->getEleve()?->removeDocument($document);
            $this->em->remove($document);
            $this->em->flush();
            $this->stockage->supprimer($fichier);
            $this->addFlash('success', 'Pièce retirée. Vous pouvez en déposer une nouvelle.');
        }

        return $this->redirectToRoute('espace_documents');
    }

    #[Route('/espace/recus/{id}', name: 'espace_recu', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function recu(Paiement $paiement, PdfGenerateur $pdf): Response
    {
        $eleve = $this->compte()->getEleve();
        if (null === $eleve || $paiement->getInscription()->getEleve() !== $eleve || $paiement->isAnnule()) {
            throw $this->createNotFoundException('Reçu introuvable.');
        }

        return $pdf->reponse('admin/paiement/recu_pdf.html.twig', [
            'paiement' => $paiement,
            'inscription' => $paiement->getInscription(),
            'eleve' => $eleve,
            'agence' => $paiement->getAgence(),
            'logo' => $this->stockage->dataUri($paiement->getAgence()->getLogo()),
        ], sprintf('recu-%s.pdf', $paiement->getNumeroRecu()));
    }

    #[Route('/espace/mot-de-passe', name: 'espace_mot_de_passe', methods: ['GET', 'POST'])]
    public function motDePasse(Request $request, UserPasswordHasherInterface $hasher): Response
    {
        $compte = $this->compte();
        $form = $this->createForm(MotDePasseType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $compte->setPassword($hasher->hashPassword($compte, (string) $form->get('nouveau')->getData()))->setMotDePasseProvisoire(false);
            $this->em->flush();
            $this->addFlash('success', 'Mot de passe modifié.');

            return $this->redirectToRoute('espace_accueil');
        }

        return $this->render('espace/mot_de_passe.html.twig', ['form' => $form, 'compte' => $compte],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    private function compte(): CompteCandidat
    {
        $compte = $this->getUser();
        if (!$compte instanceof CompteCandidat) {
            throw $this->createAccessDeniedException();
        }

        return $compte;
    }

    /** @return list<Document> pièces de l'élève (après inscription) sinon celles de la demande */
    private function documentsDe(CompteCandidat $compte): array
    {
        $eleve = $compte->getEleve();
        $documents = ($eleve ? $eleve->getDocuments() : $compte->getProspect()->getDocuments())->toArray();
        usort($documents, fn (Document $a, Document $b) => $b->getCreatedAt() <=> $a->getCreatedAt());

        return $documents;
    }

    /**
     * Pièces obligatoires et leur état : manquante, en attente de vérification, validée.
     *
     * @param list<Document> $documents
     *
     * @return list<array{type: TypeDocument, etat: string}>
     */
    private function etatPieces(array $documents): array
    {
        $etat = [];
        foreach (TypeDocument::requis() as $type) {
            $deType = array_filter($documents, fn (Document $d) => $d->getType() === $type);
            $etat[] = ['type' => $type, 'etat' => match (true) {
                [] === $deType => 'manquante',
                [] !== array_filter($deType, fn (Document $d) => $d->isValide()) => 'validee',
                default => 'attente',
            }];
        }

        return $etat;
    }

    private function verifierDocument(Document $document): void
    {
        $compte = $this->compte();
        $eleve = $compte->getEleve();
        $aMoi = $document->getProspect() === $compte->getProspect() || (null !== $eleve && $document->getEleve() === $eleve);
        if (!$aMoi) {
            throw $this->createNotFoundException('Document introuvable.');
        }
    }
}
