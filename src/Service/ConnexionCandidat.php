<?php

namespace App\Service;

use App\Entity\CompteCandidat;
use App\Entity\Prospect;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * Création des accès à « Mon espace » et connexion directe après l'inscription en ligne.
 */
class ConnexionCandidat
{
    /** Pare-feu de « Mon espace » (config/packages/security.yaml). */
    public const PARE_FEU = 'espace';

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly GestionComptes $comptes,
    ) {
    }

    public function creerCompte(Prospect $prospect, string $motDePasse): CompteCandidat
    {
        $compte = (new CompteCandidat())->setProspect($prospect)->setTelephone((string) $prospect->getTelephone());

        return $compte->setPassword($this->hasher->hashPassword($compte, $motDePasse));
    }

    /** Mot de passe provisoire (créé ou réinitialisé par l'agence) : renvoyé en clair pour être transmis une fois. */
    public function definirMotDePasseProvisoire(CompteCandidat $compte): string
    {
        $motDePasse = $this->comptes->generer();
        $compte->setPassword($this->hasher->hashPassword($compte, $motDePasse))->setMotDePasseProvisoire(true);

        return $motDePasse;
    }

    /**
     * Connecte l'inscrit sur le pare-feu « espace » alors que la requête (formulaire public) dépend
     * d'un autre pare-feu : le jeton est placé là où ce pare-feu le relira à la requête suivante.
     */
    public function connecter(Request $request, CompteCandidat $compte): void
    {
        $session = $request->getSession();
        $session->migrate(true);
        $session->set('_security_'.self::PARE_FEU, serialize(new UsernamePasswordToken($compte, self::PARE_FEU, $compte->getRoles())));
        $compte->setDerniereConnexion(new \DateTimeImmutable());
    }
}
