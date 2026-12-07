<?php

namespace App\Service;

use App\Entity\Agence;
use App\Entity\Utilisateur;
use App\Repository\AgenceRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Point unique pour le cloisonnement multi-agences :
 * un utilisateur ne voit que les données de son agence, le super admin voit tout.
 */
class AgenceContexte
{
    public const CODE_AGENCE_DEFAUT = 'AG01';

    public function __construct(
        private readonly Security $security,
        private readonly AgenceRepository $agences,
    ) {
    }

    public function getUtilisateur(): ?Utilisateur
    {
        $u = $this->security->getUser();

        return $u instanceof Utilisateur ? $u : null;
    }

    public function estSuperAdmin(): bool
    {
        return $this->security->isGranted(Utilisateur::ROLE_SUPER_ADMIN);
    }

    /** Agence de filtrage : null = toutes les agences (super admin). */
    public function getAgenceFiltre(): ?Agence
    {
        if ($this->estSuperAdmin()) {
            return null;
        }

        $agence = $this->getUtilisateur()?->getAgence();
        if (null === $agence) {
            throw new AccessDeniedException('Aucune agence n\'est rattachée à votre compte.');
        }

        return $agence;
    }

    /** Agence à affecter par défaut à une nouvelle donnée. */
    public function getAgencePourCreation(): Agence
    {
        return $this->getAgenceFiltre() ?? $this->getAgenceDefaut();
    }

    public function getAgenceDefaut(): Agence
    {
        $agence = $this->agences->findOneBy(['code' => self::CODE_AGENCE_DEFAUT])
            ?? $this->agences->findOneBy(['actif' => true], ['id' => 'ASC']);
        if (null === $agence) {
            throw new \RuntimeException('Aucune agence n\'est configurée.');
        }

        return $agence;
    }

    /** Vrai si l'utilisateur courant peut accéder à une donnée de cette agence (null = donnée globale). */
    public function peutAcceder(?Agence $agence): bool
    {
        if (null === $agence || $this->estSuperAdmin()) {
            return true;
        }

        return $this->getUtilisateur()?->getAgence()?->getId() === $agence->getId();
    }

    public function verifierAcces(?Agence $agence): void
    {
        if (!$this->peutAcceder($agence)) {
            throw new AccessDeniedException('Cette donnée appartient à une autre agence.');
        }
    }

    /**
     * Vrai si l'utilisateur peut modifier une donnée de référentiel (forfait, remise) :
     * les données globales (agence null) sont réservées au super admin.
     */
    public function peutModifierReferentiel(?Agence $agence): bool
    {
        if ($this->estSuperAdmin()) {
            return true;
        }

        return null !== $agence && $this->peutAcceder($agence);
    }
}
