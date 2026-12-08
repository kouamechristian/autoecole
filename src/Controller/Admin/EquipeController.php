<?php

namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use App\Form\UtilisateurType;
use App\Repository\UtilisateurRepository;
use App\Service\AgenceContexte;
use App\Service\GestionComptes;
use App\Service\SuppressionMultiple;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Comptes de l'équipe : création, modification, mot de passe provisoire, désactivation.
 * Gérant : comptes de son agence (secrétaire, moniteur, comptable). Super admin : tous les comptes.
 */
#[Route('/admin/equipe')]
#[IsGranted('ROLE_GERANT')]
class EquipeController extends AbstractController
{
    /** Clé de session du mot de passe provisoire à afficher une seule fois. */
    private const SESSION_ACCES = 'equipe_acces_provisoire';

    public function __construct(
        private readonly AgenceContexte $contexte,
        private readonly EntityManagerInterface $em,
        private readonly GestionComptes $comptes,
    ) {
    }

    #[Route('', name: 'admin_equipe_index', methods: ['GET'])]
    public function index(Request $request, UtilisateurRepository $repo): Response
    {
        $qb = $repo->createQueryBuilder('u')->leftJoin('u.agence', 'a')->addSelect('a')
            ->orderBy('u.actif', 'DESC')->addOrderBy('u.nom', 'ASC')->addOrderBy('u.prenom', 'ASC');
        if ($agence = $this->contexte->getAgenceFiltre()) {
            $qb->andWhere('u.agence = :agence')->setParameter('agence', $agence);
        }
        $role = $request->query->getString('role');
        if (isset(Utilisateur::ROLES_LIBELLES[$role])) {
            $qb->andWhere('u.roles LIKE :role')->setParameter('role', '%"'.$role.'"%');
        }

        return $this->render('admin/equipe/index.html.twig', [
            'utilisateurs' => $qb->getQuery()->getResult(),
            'role' => $role,
            'moi' => $this->utilisateur(),
        ]);
    }

    /**
     * Suppression multiple : seulement les comptes jamais utilisés (aucune inscription, aucun encaissement,
     * aucune séance, aucun prospect ni document enregistré). Sinon : désactiver le compte.
     */
    #[Route('/supprimer', name: 'admin_equipe_supprimer', methods: ['POST'])]
    public function supprimer(Request $request, UtilisateurRepository $repo, SuppressionMultiple $suppression): Response
    {
        $ids = $suppression->identifiants($request, 'equipe_supprimer');
        $utilises = [];
        foreach ([
            'SELECT IDENTITY(i.creePar) FROM App\Entity\Inscription i WHERE i.creePar IN (:ids)',
            'SELECT IDENTITY(i.moniteurReferent) FROM App\Entity\Inscription i WHERE i.moniteurReferent IN (:ids)',
            'SELECT IDENTITY(i.remiseValideePar) FROM App\Entity\Inscription i WHERE i.remiseValideePar IN (:ids)',
            'SELECT IDENTITY(p.encaissePar) FROM App\Entity\Paiement p WHERE p.encaissePar IN (:ids)',
            'SELECT IDENTITY(p.annulePar) FROM App\Entity\Paiement p WHERE p.annulePar IN (:ids)',
            'SELECT IDENTITY(s.moniteur) FROM App\Entity\Seance s WHERE s.moniteur IN (:ids)',
            'SELECT IDENTITY(pr.creePar) FROM App\Entity\Prospect pr WHERE pr.creePar IN (:ids)',
            'SELECT IDENTITY(d.ajoutePar) FROM App\Entity\Document d WHERE d.ajoutePar IN (:ids)',
            'SELECT IDENTITY(d.validePar) FROM App\Entity\Document d WHERE d.validePar IN (:ids)',
        ] as $dql) {
            array_push($utilises, ...$suppression->utilises($dql, $ids));
        }
        $moi = $this->utilisateur();

        $suppression->executer(
            $ids ? $repo->findBy(['id' => $ids]) : [],
            fn (Utilisateur $u) => match (true) {
                $u === $moi => 'vous ne pouvez pas supprimer votre propre compte',
                !$this->comptes->peutGerer($moi, $u) => 'vous ne pouvez pas gérer ces comptes',
                in_array($u->getId(), $utilises, true) => 'ils ont déjà travaillé dans l\'application (historique à garder), désactivez-les à la place',
                default => null,
            },
            fn (Utilisateur $u) => $u->getNomComplet(),
            'compte(s)',
        );

        return $this->redirectToRoute('admin_equipe_index');
    }

    #[Route('/nouveau', name: 'admin_equipe_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $moi = $this->utilisateur();
        $compte = (new Utilisateur())->setAgence($moi->getAgence())->setRolePrincipal(Utilisateur::ROLE_SECRETAIRE);
        $form = $this->createForm(UtilisateurType::class, $compte, [
            'roles' => $this->comptes->rolesAttribuables($moi),
            'choix_agence' => $moi->isSuperAdmin(),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            $this->normaliser($compte, $moi, $form);
            if ($form->isValid()) {
                $motDePasse = $this->comptes->definirMotDePasseProvisoire($compte);
                $this->em->persist($compte);
                $this->em->flush();

                return $this->versAcces($request, $compte, $motDePasse, 'Compte créé pour '.$compte->getNomComplet().'.');
            }
        }

        return $this->render('admin/equipe/form.html.twig', ['form' => $form, 'compte' => $compte, 'titre' => 'Nouveau compte'],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/modifier', name: 'admin_equipe_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Utilisateur $compte): Response
    {
        $moi = $this->utilisateur();
        if ($compte === $moi) {
            return $this->redirectToRoute('admin_mon_compte');
        }
        $this->verifierDroit($compte);
        $form = $this->createForm(UtilisateurType::class, $compte, [
            'roles' => $this->comptes->rolesAttribuables($moi),
            'choix_agence' => $moi->isSuperAdmin(),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            $this->normaliser($compte, $moi, $form);
            if ($form->isValid()) {
                $this->em->flush();
                $this->addFlash('success', 'Compte de '.$compte->getNomComplet().' mis à jour.');

                return $this->redirectToRoute('admin_equipe_index');
            }
        }

        return $this->render('admin/equipe/form.html.twig', ['form' => $form, 'compte' => $compte, 'titre' => 'Modifier le compte de '.$compte->getNomComplet()],
            new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    /** Nouveau mot de passe provisoire (mot de passe oublié). */
    #[Route('/{id}/reinitialiser', name: 'admin_equipe_reinitialiser', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reinitialiser(Request $request, Utilisateur $compte): Response
    {
        $this->verifierDroit($compte);
        $this->verifierCsrf($request, $compte);
        $motDePasse = $this->comptes->definirMotDePasseProvisoire($compte);
        $this->em->flush();

        return $this->versAcces($request, $compte, $motDePasse, 'Mot de passe de '.$compte->getNomComplet().' réinitialisé.');
    }

    #[Route('/{id}/actif', name: 'admin_equipe_actif', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function actif(Request $request, Utilisateur $compte): Response
    {
        $this->verifierDroit($compte);
        $this->verifierCsrf($request, $compte);
        $compte->setActif(!$compte->isActif());
        $this->em->flush();
        $this->addFlash($compte->isActif() ? 'success' : 'warning', $compte->isActif()
            ? 'Compte de '.$compte->getNomComplet().' réactivé : il peut de nouveau se connecter.'
            : 'Compte de '.$compte->getNomComplet().' désactivé : il ne peut plus se connecter (il est déconnecté s\'il était en ligne).');

        return $this->redirectToRoute('admin_equipe_index');
    }

    /** Affiche une seule fois le mot de passe provisoire, à transmettre à la personne. */
    #[Route('/{id}/acces', name: 'admin_equipe_acces', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function acces(Request $request, Utilisateur $compte): Response
    {
        $this->verifierDroit($compte);
        $acces = $request->getSession()->remove(self::SESSION_ACCES);
        if (!is_array($acces) || ($acces['id'] ?? null) !== $compte->getId()) {
            $this->addFlash('info', 'Le mot de passe provisoire n\'est affiché qu\'une fois. Utilisez « Réinitialiser le mot de passe » pour en générer un nouveau.');

            return $this->redirectToRoute('admin_equipe_index');
        }

        $reponse = $this->render('admin/equipe/acces.html.twig', ['compte' => $compte, 'motDePasse' => $acces['motDePasse']]);
        $reponse->headers->set('Cache-Control', 'no-store, private');

        return $reponse;
    }

    private function versAcces(Request $request, Utilisateur $compte, string $motDePasse, string $message): Response
    {
        $request->getSession()->set(self::SESSION_ACCES, ['id' => $compte->getId(), 'motDePasse' => $motDePasse]);
        $this->addFlash('success', $message);

        return $this->redirectToRoute('admin_equipe_acces', ['id' => $compte->getId()]);
    }

    /** E-mail en minuscules, agence imposée au gérant, agence obligatoire sauf pour un super admin. */
    private function normaliser(Utilisateur $compte, Utilisateur $moi, \Symfony\Component\Form\FormInterface $form): void
    {
        $compte->setEmail(mb_strtolower(trim((string) $compte->getEmail())));
        if (!$moi->isSuperAdmin()) {
            $compte->setAgence($moi->getAgence());
        }
        if ($compte->isSuperAdmin()) {
            $compte->setAgence(null);
        } elseif (null === $compte->getAgence() && $form->has('agence')) {
            $form->get('agence')->addError(new FormError('Choisissez l\'agence de ce compte.'));
        }
        if (!in_array($compte->getRolePrincipal(), $this->comptes->rolesAttribuables($moi), true)) {
            $form->get('rolePrincipal')->addError(new FormError('Vous ne pouvez pas attribuer ce rôle.'));
        }
    }

    private function verifierDroit(Utilisateur $compte): void
    {
        if (!$this->comptes->peutGerer($this->utilisateur(), $compte)) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas gérer ce compte.');
        }
    }

    private function verifierCsrf(Request $request, Utilisateur $compte): void
    {
        if (!$this->isCsrfTokenValid('compte-'.$compte->getId(), $request->request->getString('_token'))) {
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
