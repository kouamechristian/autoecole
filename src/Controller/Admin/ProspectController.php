<?php

namespace App\Controller\Admin;

use App\Entity\CompteCandidat;
use App\Entity\Prospect;
use App\Entity\Utilisateur;
use App\Enum\SourceProspect;
use App\Enum\StatutProspect;
use App\Form\ProspectType;
use App\Repository\CompteCandidatRepository;
use App\Repository\ProspectRepository;
use App\Service\AgenceContexte;
use App\Service\ConnexionCandidat;
use App\Service\SuppressionMultiple;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Suivi des prospects et préinscriptions (secrétaire, gérant, super admin).
 */
#[Route('/admin/prospects')]
#[IsGranted('ROLE_SECRETAIRE')]
class ProspectController extends AbstractController
{
    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', name: 'admin_prospect_index', methods: ['GET'])]
    public function index(Request $request, ProspectRepository $repo): Response
    {
        $q = $request->query->getString('q');
        $statut = StatutProspect::tryFrom($request->query->getString('statut'));
        $source = SourceProspect::tryFrom($request->query->getString('source'));
        $rappels = $request->query->getBoolean('rappels');
        $page = max(1, $request->query->getInt('page', 1));
        $agence = $this->contexte->getAgenceFiltre();
        $prospects = $repo->rechercher($agence, $q, $statut, $source, $rappels, $page);

        return $this->render('admin/prospect/index.html.twig', [
            'prospects' => $prospects,
            'q' => $q,
            'statut' => $statut,
            'source' => $source,
            'rappels' => $rappels,
            'page' => $page,
            'nbPages' => max(1, (int) ceil(count($prospects) / ProspectRepository::PAR_PAGE)),
            'total' => count($prospects),
            'compteurs' => $repo->compterParStatut($agence),
        ]);
    }

    /**
     * Suppression multiple (l'élève créé à partir d'un prospect converti est conservé).
     * L'accès « Mon espace » est supprimé avec le prospect ; les pièces déposées en ligne qui n'ont pas
     * encore été rattachées à un élève sont effacées (fichiers compris).
     */
    #[Route('/supprimer', name: 'admin_prospect_supprimer', methods: ['POST'])]
    public function supprimer(Request $request, ProspectRepository $repo, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'prospects_supprimer');

        $suppression->executer(
            $ids ? $repo->findBy(['id' => $ids]) : [],
            fn (Prospect $p) => $this->contexte->peutAcceder($p->getAgence()) ? null : 'ils appartiennent à une autre agence',
            fn (Prospect $p) => $p->getNomComplet(),
            'prospect(s)',
            function (Prospect $p): array {
                $fichiers = [];
                foreach ($p->getDocuments() as $d) {
                    if (null === $d->getEleve()) {
                        $fichiers[] = $d->getFichier();
                        $this->em->remove($d);
                    }
                }

                return $fichiers;
            },
        );

        return $this->redirectToRoute('admin_prospect_index');
    }

    #[Route('/nouveau', name: 'admin_prospect_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $prospect = (new Prospect())->setAgence($this->contexte->getAgencePourCreation())->setCreePar($this->utilisateur());

        return $this->formulaire($request, $prospect, 'Nouveau prospect');
    }

    #[Route('/{id}', name: 'admin_prospect_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Prospect $prospect): Response
    {
        $this->contexte->verifierAcces($prospect->getAgence());

        return $this->render('admin/prospect/show.html.twig', ['prospect' => $prospect, 'statuts' => StatutProspect::cases()]);
    }

    #[Route('/{id}/modifier', name: 'admin_prospect_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Prospect $prospect): Response
    {
        $this->contexte->verifierAcces($prospect->getAgence());

        return $this->formulaire($request, $prospect, 'Modifier le prospect');
    }

    /** Changement rapide de statut depuis la liste ou la fiche. */
    #[Route('/{id}/statut', name: 'admin_prospect_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function statut(Request $request, Prospect $prospect): Response
    {
        $this->contexte->verifierAcces($prospect->getAgence());
        $this->verifierCsrf($prospect, $request);

        $statut = StatutProspect::tryFrom($request->request->getString('statut'));
        if ($statut && $statut !== $prospect->getStatut()) {
            $prospect->ajouterNote('Statut : '.$prospect->getStatut()->label().' → '.$statut->label().'.', $this->utilisateur());
            $prospect->setStatut($statut);
            $this->em->flush();
            $this->addFlash('success', $prospect->getNomComplet().' : statut « '.$statut->label().' ».');
        }

        // Retour uniquement vers une URL interne (pas de redirection ouverte).
        $retour = $request->request->getString('retour');
        if (!str_starts_with($retour, '/admin/') || str_starts_with($retour, '//')) {
            $retour = $this->generateUrl('admin_prospect_index');
        }

        return $this->redirect($retour);
    }

    #[Route('/{id}/note', name: 'admin_prospect_note', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function note(Request $request, Prospect $prospect): Response
    {
        $this->contexte->verifierAcces($prospect->getAgence());
        $this->verifierCsrf($prospect, $request);

        $texte = mb_substr(trim($request->request->getString('note')), 0, 2000);
        if ('' !== $texte) {
            $prospect->ajouterNote($texte, $this->utilisateur());
            if ($date = $request->request->getString('dateRappel')) {
                $prospect->setDateRappel(\DateTimeImmutable::createFromFormat('!Y-m-d', $date) ?: $prospect->getDateRappel());
            }
            $this->em->flush();
            $this->addFlash('success', 'Note ajoutée.');
        }

        return $this->redirectToRoute('admin_prospect_show', ['id' => $prospect->getId()]);
    }

    /**
     * Crée l'accès à « Mon espace » (prospect inscrit en agence ou par téléphone) ou en réinitialise
     * le mot de passe (oubli). Le mot de passe provisoire n'est affiché qu'une fois ; l'inscrit doit le changer.
     */
    #[Route('/{id}/espace', name: 'admin_prospect_espace', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function espace(Request $request, Prospect $prospect, CompteCandidatRepository $comptes, ConnexionCandidat $connexion): Response
    {
        $this->contexte->verifierAcces($prospect->getAgence());
        $this->verifierCsrf($prospect, $request);

        $compte = $prospect->getCompte();
        if (null === $compte) {
            $existant = $comptes->parTelephone($prospect->getTelephone());
            if ($existant) {
                $this->addFlash('danger', sprintf('Le numéro %s a déjà un espace (demande de %s) : un numéro ne peut ouvrir qu\'un seul espace.',
                    $prospect->getTelephone(), $existant->getProspect()->getNomComplet()));

                return $this->redirectToRoute('admin_prospect_show', ['id' => $prospect->getId()]);
            }
            $compte = (new CompteCandidat())->setProspect($prospect)->setTelephone((string) $prospect->getTelephone());
            $this->em->persist($compte);
        }
        $creation = null === $compte->getId();
        $motDePasse = $connexion->definirMotDePasseProvisoire($compte);
        $prospect->ajouterNote($creation ? 'Accès « Mon espace » créé.' : 'Mot de passe « Mon espace » réinitialisé.', $this->utilisateur());
        $this->em->flush();

        $reponse = $this->render('admin/prospect/acces_espace.html.twig', [
            'prospect' => $prospect, 'compte' => $compte, 'motDePasse' => $motDePasse, 'creation' => $creation,
        ]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    /** Ouvre le formulaire élève pré-rempli ; le prospect passe « inscrit » à l'enregistrement de l'élève. */
    #[Route('/{id}/convertir', name: 'admin_prospect_convertir', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function convertir(Prospect $prospect): Response
    {
        $this->contexte->verifierAcces($prospect->getAgence());
        if ($prospect->getEleve()) {
            $this->addFlash('info', 'Ce prospect a déjà été converti en élève.');

            return $this->redirectToRoute('admin_eleve_show', ['id' => $prospect->getEleve()->getId()]);
        }

        return $this->redirectToRoute('admin_eleve_new', ['prospect' => $prospect->getId()]);
    }

    private function formulaire(Request $request, Prospect $prospect, string $titre): Response
    {
        $form = $this->createForm(ProspectType::class, $prospect, [
            'agence' => $prospect->getAgence(),
            'choix_agence' => $this->contexte->estSuperAdmin() && null === $prospect->getId(),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $prospect->ajouterNote((string) $form->get('nouvelleNote')->getData(), $this->utilisateur());
            $this->em->persist($prospect);
            $this->em->flush();
            $this->addFlash('success', 'Prospect « '.$prospect->getNomComplet().' » enregistré.');

            return $this->redirectToRoute('admin_prospect_show', ['id' => $prospect->getId()]);
        }

        return $this->render('admin/prospect/form.html.twig', ['form' => $form, 'prospect' => $prospect, 'titre' => $titre]);
    }

    private function verifierCsrf(Prospect $prospect, Request $request): void
    {
        if (!$this->isCsrfTokenValid('prospect-'.$prospect->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }

    private function utilisateur(): Utilisateur
    {
        /** @var Utilisateur $u */
        $u = $this->getUser();

        return $u;
    }
}
