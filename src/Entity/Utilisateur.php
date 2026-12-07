<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cet email.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_SUPER_ADMIN = 'ROLE_SUPER_ADMIN';
    public const ROLE_GERANT = 'ROLE_GERANT';
    public const ROLE_SECRETAIRE = 'ROLE_SECRETAIRE';
    public const ROLE_MONITEUR = 'ROLE_MONITEUR';
    public const ROLE_COMPTABLE = 'ROLE_COMPTABLE';

    public const ROLES_LIBELLES = [
        self::ROLE_SUPER_ADMIN => 'Super administrateur',
        self::ROLE_GERANT => 'Gérant',
        self::ROLE_SECRETAIRE => 'Secrétaire',
        self::ROLE_MONITEUR => 'Moniteur',
        self::ROLE_COMPTABLE => 'Comptable',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Indiquez l\'adresse e-mail.')]
    #[Assert\Email(message: 'Adresse e-mail invalide.')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez le nom.')]
    #[Assert\Length(max: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez le prénom.')]
    #[Assert\Length(max: 100)]
    private ?string $prenom = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Regex('/^[+0-9 ().-]{8,20}$/', message: 'Numéro de téléphone invalide.')]
    private ?string $telephone = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    /** Null pour le super administrateur (accès à toutes les agences). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Agence $agence = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** Mot de passe donné par un administrateur : à changer à la prochaine connexion. */
    #[ORM\Column(options: ['default' => false])]
    private bool $motDePasseProvisoire = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $derniereConnexion = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->getNomComplet();
    }

    public function getNomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    /** Libellé du rôle principal (le plus élevé). */
    public function getRolePrincipalLibelle(): string
    {
        foreach (self::ROLES_LIBELLES as $role => $libelle) {
            if (in_array($role, $this->roles, true)) {
                return $libelle;
            }
        }

        return 'Utilisateur';
    }

    /** Rôle principal (le plus élevé), ex. ROLE_SECRETAIRE ; null si aucun rôle métier. */
    public function getRolePrincipal(): ?string
    {
        foreach (array_keys(self::ROLES_LIBELLES) as $role) {
            if (in_array($role, $this->roles, true)) {
                return $role;
            }
        }

        return null;
    }

    /** Un compte n'a qu'un rôle métier. */
    public function setRolePrincipal(?string $role): static
    {
        $this->roles = $role ? [$role] : [];

        return $this;
    }

    public function isSuperAdmin(): bool
    {
        return in_array(self::ROLE_SUPER_ADMIN, $this->roles, true);
    }

    public function isMotDePasseProvisoire(): bool { return $this->motDePasseProvisoire; }
    public function setMotDePasseProvisoire(bool $provisoire): static { $this->motDePasseProvisoire = $provisoire; return $this; }

    public function getDerniereConnexion(): ?\DateTimeImmutable { return $this->derniereConnexion; }
    public function setDerniereConnexion(?\DateTimeImmutable $date): static { $this->derniereConnexion = $date; return $this; }

    public function getId(): ?int { return $this->id; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(string $email): static { $this->email = $email; return $this; }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(string $password): static { $this->password = $password; return $this; }

    /**
     * Ne pas stocker le hash complet en session (recommandation Symfony 7.3+).
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', (string) $this->password);

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function getPrenom(): ?string { return $this->prenom; }
    public function setPrenom(string $prenom): static { $this->prenom = $prenom; return $this; }

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $telephone): static { $this->telephone = $telephone; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getAgence(): ?Agence { return $this->agence; }
    public function setAgence(?Agence $agence): static { $this->agence = $agence; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
