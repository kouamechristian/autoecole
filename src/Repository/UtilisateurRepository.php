<?php

namespace App\Repository;

use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    /**
     * Moniteurs actifs (rôle ROLE_MONITEUR), de l'agence si elle est précisée, par nom.
     *
     * @return list<Utilisateur>
     */
    public function moniteurs(?\App\Entity\Agence $agence): array
    {
        $qb = $this->createQueryBuilder('u')
            ->andWhere('u.actif = true')->andWhere('u.roles LIKE :role')->setParameter('role', '%"'.Utilisateur::ROLE_MONITEUR.'"%')
            ->orderBy('u.nom', 'ASC')->addOrderBy('u.prenom', 'ASC');
        if (null !== $agence) {
            $qb->andWhere('u.agence = :agence')->setParameter('agence', $agence);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Re-hash automatique du mot de passe quand l'algorithme évolue.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof Utilisateur) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }
}
