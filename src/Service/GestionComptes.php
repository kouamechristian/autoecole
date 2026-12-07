<?php

namespace App\Service;

use App\Entity\Utilisateur;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Règles de gestion des comptes de l'équipe.
 * - Super admin : gère tous les comptes, attribue tous les rôles.
 * - Gérant : gère les secrétaires, moniteurs et comptables de son agence.
 * - Personne ne gère son propre compte depuis l'écran Équipe (rôle, désactivation) : voir « Mon compte ».
 */
class GestionComptes
{
    /** Caractères sans ambiguïté à la lecture (pas de 0/O, 1/l/I). */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    /** @return array<string, string> libellé => rôle */
    public function rolesAttribuables(Utilisateur $acteur): array
    {
        $roles = $acteur->isSuperAdmin()
            ? Utilisateur::ROLES_LIBELLES
            : array_intersect_key(Utilisateur::ROLES_LIBELLES, array_flip([Utilisateur::ROLE_SECRETAIRE, Utilisateur::ROLE_MONITEUR, Utilisateur::ROLE_COMPTABLE]));

        return array_flip($roles);
    }

    /** L'acteur peut-il modifier, désactiver ou réinitialiser ce compte ? */
    public function peutGerer(Utilisateur $acteur, Utilisateur $cible): bool
    {
        if ($acteur === $cible) {
            return false;
        }
        if ($acteur->isSuperAdmin()) {
            return true;
        }

        return in_array($cible->getRolePrincipal(), $this->rolesAttribuables($acteur), true)
            && null !== $acteur->getAgence() && $cible->getAgence() === $acteur->getAgence();
    }

    /** Génère un mot de passe provisoire, l'enregistre (haché) et le renvoie en clair pour être transmis une fois. */
    public function definirMotDePasseProvisoire(Utilisateur $utilisateur): string
    {
        $motDePasse = $this->generer();
        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse))->setMotDePasseProvisoire(true);

        return $motDePasse;
    }

    /** 10 caractères lisibles, avec au moins une majuscule, une minuscule et un chiffre. */
    private function generer(): string
    {
        do {
            $mdp = '';
            for ($i = 0; $i < 10; ++$i) {
                $mdp .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (!preg_match('/[A-Z]/', $mdp) || !preg_match('/[a-z]/', $mdp) || !preg_match('/[0-9]/', $mdp));

        return $mdp;
    }
}
