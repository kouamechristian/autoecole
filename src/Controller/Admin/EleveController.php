<?php

namespace App\Controller\Admin;

use App\Entity\Document;
use App\Entity\Eleve;
use App\Entity\Prospect;
use App\Entity\Utilisateur;
use App\Enum\StatutParcours;
use App\Enum\StatutProspect;
use App\Form\DocumentType;
use App\Form\EleveType;
use App\Repository\EleveRepository;
use App\Service\AgenceContexte;
use App\Service\MatriculeGenerateur;
use App\Service\StockageFichiers;
use App\Service\SuppressionMultiple;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des élèves : création/modification par secrétaire, gérant et super admin ;
 * consultation par moniteur et comptable.
 */
#[Route('/admin/eleves')]
#[IsGranted('ROLE_USER')]
class EleveController extends AbstractController
{
    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
        private readonly StockageFichiers $stockage,
    ) {
    }

    #[Route('', name: 'admin_eleve_index', methods: ['GET'])]
    public function index(Request $request, EleveRepository $repo): Response
    {
        $q = $request->query->getString('q');
        $statut = StatutParcours::tryFrom($request->query->getString('statut'));
        $page = max(1, $request->query->getInt('page', 1));
        $eleves = $repo->rechercher($this->contexte->getAgenceFiltre(), $q, $statut, $page);

        return $this->render('admin/eleve/index.html.twig', [
            'eleves' => $eleves,
            'q' => $q,
            'statut' => $statut,
            'statuts' => StatutParcours::cases(),
            'page' => $page,
            'nbPages' => max(1, (int) ceil(count($eleves) / EleveRepository::PAR_PAGE)),
            'total' => count($eleves),
        ]);
    }

    /**
     * Suppression multiple : seulement les élèves sans aucune inscription (donc sans paiement,
     * séance ni examen). Leurs documents et leur photo sont effacés ; un prospect converti garde sa fiche.
     */
    #[Route('/supprimer', name: 'admin_eleve_supprimer', methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function supprimer(Request $request, EleveRepository $repo, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'eleves_supprimer');
        $inscrits = $suppression->utilises('SELECT DISTINCT IDENTITY(i.eleve) FROM App\Entity\Inscription i WHERE i.eleve IN (:ids)', $ids);

        $suppression->executer(
            $ids ? $repo->findBy(['id' => $ids]) : [],
            fn (Eleve $e) => match (true) {
                !$this->contexte->peutAcceder($e->getAgence()) => 'ils appartiennent à une autre agence',
                in_array($e->getId(), $inscrits, true) => 'ils ont une inscription (paiements, séances, examens) à conserver',
                default => null,
            },
            fn (Eleve $e) => $e->getNomComplet().' ('.$e->getMatricule().')',
            'élève(s)',
            fn (Eleve $e) => [$e->getPhoto(), ...array_map(fn (Document $d) => $d->getFichier(), $e->getDocuments()->toArray())],
        );

        return $this->redirectToRoute('admin_eleve_index');
    }

    #[Route('/nouveau', name: 'admin_eleve_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function new(Request $request, MatriculeGenerateur $matricules): Response
    {
        $eleve = (new Eleve())->setAgence($this->contexte->getAgencePourCreation());

        // Conversion d'un prospect : formulaire pré-rempli, agence du prospect.
        $prospect = null;
        if ($idProspect = $request->query->getInt('prospect')) {
            $prospect = $this->em->find(Prospect::class, $idProspect);
            if (!$prospect) {
                throw $this->createNotFoundException('Prospect introuvable.');
            }
            $this->contexte->verifierAcces($prospect->getAgence());
            if ($prospect->getEleve()) {
                return $this->redirectToRoute('admin_eleve_show', ['id' => $prospect->getEleve()->getId()]);
            }
            $eleve->setAgence($prospect->getAgence())->setNom($prospect->getNom())->setPrenom($prospect->getPrenom())
                ->setTelephone($prospect->getTelephone())->setEmail($prospect->getEmail())
                ->setCategoriePermis($prospect->getCategoriePrincipale());
        }

        $form = $this->createForm(EleveType::class, $eleve, ['choix_agence' => $this->contexte->estSuperAdmin() && !$prospect]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $eleve->setMatricule($matricules->generer($eleve->getAgence()));
            $this->em->persist($eleve);
            $this->em->flush();
            $this->traiterPhoto($form, $eleve);
            if ($prospect) {
                /** @var Utilisateur $u */
                $u = $this->getUser();
                $prospect->setEleve($eleve)->setStatut(StatutProspect::INSCRIT)
                    ->ajouterNote('Converti en élève, matricule '.$eleve->getMatricule().'.', $u);
                // Pièces déposées en ligne avant l'inscription : elles rejoignent le dossier de l'élève.
                foreach ($prospect->getDocuments() as $document) {
                    $eleve->addDocument($document);
                }
            }
            $this->em->flush();

            $this->addFlash('success', sprintf('Élève %s créé avec le matricule %s.', $eleve->getNomComplet(), $eleve->getMatricule()));
            if ($prospect && !$prospect->getForfaits()->isEmpty()) {
                $libelles = array_map(fn ($f) => $f->getLibelle(), $prospect->getForfaitsTries());
                $pluriel = count($libelles) > 1 ? 's' : '';
                $this->addFlash('info', sprintf('Formule%s souhaitée%s par le prospect : %s. Vous pouvez créer l\'inscription.', $pluriel, $pluriel, implode(', ', $libelles)));
            }

            return $this->redirectToRoute('admin_eleve_show', ['id' => $eleve->getId()]);
        }

        return $this->render('admin/eleve/form.html.twig', [
            'form' => $form,
            'eleve' => $eleve,
            'prospect' => $prospect,
            'titre' => $prospect ? 'Convertir le prospect en élève' : 'Nouvel élève',
        ]);
    }

    #[Route('/{id}', name: 'admin_eleve_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Request $request, Eleve $eleve): Response
    {
        $this->contexte->verifierAcces($eleve->getAgence());

        $document = (new Document())->setEleve($eleve);
        $formDocument = $this->createForm(DocumentType::class, $document, [
            'action' => $this->generateUrl('admin_eleve_show', ['id' => $eleve->getId(), '_fragment' => 'documents']),
        ]);
        $formDocument->handleRequest($request);
        if ($formDocument->isSubmitted()) {
            $this->denyAccessUnlessGranted('ROLE_SECRETAIRE');
            if ($formDocument->isValid()) {
                $fichier = $formDocument->get('fichierUpload')->getData();
                $document
                    ->setFichier($this->stockage->enregistrer($fichier, 'eleves/'.$eleve->getId()))
                    ->setNomOriginal($fichier->getClientOriginalName())
                    ->setMimeType($fichier->getClientMimeType())
                    ->setAjoutePar($this->getUtilisateur());
                $eleve->addDocument($document);
                $this->em->persist($document);
                $this->em->flush();
                $this->addFlash('success', 'Document « '.$document->getType()->label().' » ajouté.');

                return $this->redirectToRoute('admin_eleve_show', ['id' => $eleve->getId(), '_fragment' => 'documents']);
            }
            $this->addFlash('danger', 'Le document n\'a pas pu être ajouté : vérifiez le formulaire dans l\'onglet Documents.');
        }

        $seances = $paiements = $examens = [];
        foreach ($eleve->getInscriptions() as $inscription) {
            array_push($seances, ...$inscription->getSeances());
            array_push($paiements, ...$inscription->getPaiements());
            array_push($examens, ...$inscription->getExamens());
        }

        return $this->render('admin/eleve/show.html.twig', [
            'eleve' => $eleve,
            'formDocument' => $formDocument,
            'seances' => $seances,
            'paiements' => $paiements,
            'examens' => $examens,
            'ongletDocuments' => $formDocument->isSubmitted(),
        ], new Response(status: $formDocument->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/modifier', name: 'admin_eleve_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_SECRETAIRE')]
    public function edit(Request $request, Eleve $eleve): Response
    {
        $this->contexte->verifierAcces($eleve->getAgence());

        $form = $this->createForm(EleveType::class, $eleve, ['choix_agence' => false]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->traiterPhoto($form, $eleve);
            $this->em->flush();
            $this->addFlash('success', 'Fiche élève mise à jour.');

            return $this->redirectToRoute('admin_eleve_show', ['id' => $eleve->getId()]);
        }

        return $this->render('admin/eleve/form.html.twig', ['form' => $form, 'eleve' => $eleve, 'titre' => 'Modifier '.$eleve->getNomComplet()]);
    }

    #[Route('/{id}/photo', name: 'admin_eleve_photo', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function photo(Eleve $eleve): Response
    {
        $this->contexte->verifierAcces($eleve->getAgence());
        if (!$this->stockage->existe($eleve->getPhoto())) {
            throw $this->createNotFoundException('Aucune photo.');
        }

        $reponse = new BinaryFileResponse($this->stockage->cheminAbsolu($eleve->getPhoto()));
        $reponse->setPrivate();

        return $reponse;
    }

    private function traiterPhoto(FormInterface $form, Eleve $eleve): void
    {
        $photo = $form->get('photoFichier')->getData();
        if (!$photo) {
            return;
        }
        $ancienne = $eleve->getPhoto();
        $eleve->setPhoto($this->stockage->enregistrer($photo, 'eleves/'.$eleve->getId()));
        $this->stockage->supprimer($ancienne);
    }

    private function getUtilisateur(): Utilisateur
    {
        /** @var Utilisateur $u */
        $u = $this->getUser();

        return $u;
    }
}
