<?php

namespace App\Repository;

use App\Entity\CompteCandidat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<CompteCandidat>
 */
class CompteCandidatRepository extends ServiceEntityRepository implements UserLoaderInterface, PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CompteCandidat::class);
    }

    /** Connexion avec le numéro tel qu'il est saisi (espaces, +225…). */
    public function loadUserByIdentifier(string $identifier): ?CompteCandidat
    {
        $telephone = CompteCandidat::normaliserTelephone($identifier);

        return '' === $telephone ? null : $this->findOneBy(['telephone' => $telephone]);
    }

    public function parTelephone(?string $telephone): ?CompteCandidat
    {
        return $this->loadUserByIdentifier((string) $telephone);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof CompteCandidat) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }
        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }
}
