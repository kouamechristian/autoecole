<?php

namespace App\Entity;

use App\Repository\CompteCandidatRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Accès d'un inscrit en ligne à son espace sur le site vitrine (« Mon espace »).
 * Identifiant : le numéro de téléphone, enregistré normalisé (chiffres seuls, sans indicatif +225).
 */
#[ORM\Entity(repositoryClass: CompteCandidatRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_CANDIDAT_TELEPHONE', fields: ['telephone'])]
class CompteCandidat implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE = 'ROLE_CANDIDAT';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private ?string $telephone = null;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\OneToOne(inversedBy: 'compte')]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?Prospect $prospect = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $motDePasseProvisoire = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $derniereConnexion = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * « +225 07 10 26 67 64 », « 0710266764 » ou « 00225 0710266764 » donnent tous « 0710266764 ».
     */
    public static function normaliserTelephone(?string $telephone): string
    {
        $chiffres = preg_replace('/\D+/', '', (string) $telephone) ?? '';
        if (str_starts_with($chiffres, '00')) {
            $chiffres = substr($chiffres, 2);
        }
        if (13 === strlen($chiffres) && str_starts_with($chiffres, '225')) {
            $chiffres = substr($chiffres, 3);
        }

        return $chiffres;
    }

    public function getId(): ?int { return $this->id; }

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(string $telephone): static { $this->telephone = self::normaliserTelephone($telephone); return $this; }

    public function getProspect(): ?Prospect { return $this->prospect; }
    public function setProspect(Prospect $prospect): static { $this->prospect = $prospect; return $this; }

    /** Élève créé par l'agence à partir de la demande (null tant que l'inscription n'est pas finalisée). */
    public function getEleve(): ?Eleve { return $this->prospect?->getEleve(); }

    public function isMotDePasseProvisoire(): bool { return $this->motDePasseProvisoire; }
    public function setMotDePasseProvisoire(bool $provisoire): static { $this->motDePasseProvisoire = $provisoire; return $this; }

    public function getDerniereConnexion(): ?\DateTimeImmutable { return $this->derniereConnexion; }
    public function setDerniereConnexion(?\DateTimeImmutable $date): static { $this->derniereConnexion = $date; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getUserIdentifier(): string { return (string) $this->telephone; }

    public function getRoles(): array { return [self::ROLE]; }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(string $password): static { $this->password = $password; return $this; }

    public function eraseCredentials(): void
    {
    }

    /** Seul le hachage du mot de passe est mis en session (pas tout le prospect). */
    public function __serialize(): array
    {
        return ['id' => $this->id, 'telephone' => $this->telephone, 'password' => $this->password];
    }

    public function __unserialize(array $donnees): void
    {
        $this->id = $donnees['id'];
        $this->telephone = $donnees['telephone'];
        $this->password = $donnees['password'];
    }
}
