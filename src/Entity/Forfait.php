<?php

namespace App\Entity;

use App\Repository\ForfaitRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ForfaitRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Forfait
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Null = forfait commun à toutes les agences. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Agence $agence = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    private ?string $libelle = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une catégorie de permis.')]
    private ?CategoriePermis $categoriePermis = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $nbHeuresCode = 0;

    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $nbHeuresConduite = 0;

    /** Prix en FCFA (entier). */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $prix = 0;

    /** Prix d'une heure de conduite supplémentaire au-delà du forfait, en FCFA. */
    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $prixHeureSupConduite = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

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
        return $this->libelle.' – '.number_format($this->prix, 0, ',', ' ').' FCFA';
    }

    public function getId(): ?int { return $this->id; }

    public function getAgence(): ?Agence { return $this->agence; }
    public function setAgence(?Agence $agence): static { $this->agence = $agence; return $this; }

    public function getLibelle(): ?string { return $this->libelle; }
    public function setLibelle(string $libelle): static { $this->libelle = $libelle; return $this; }

    public function getCategoriePermis(): ?CategoriePermis { return $this->categoriePermis; }
    public function setCategoriePermis(?CategoriePermis $categoriePermis): static { $this->categoriePermis = $categoriePermis; return $this; }

    public function getNbHeuresCode(): int { return $this->nbHeuresCode; }
    public function setNbHeuresCode(int $nbHeuresCode): static { $this->nbHeuresCode = $nbHeuresCode; return $this; }

    public function getNbHeuresConduite(): int { return $this->nbHeuresConduite; }
    public function setNbHeuresConduite(int $nbHeuresConduite): static { $this->nbHeuresConduite = $nbHeuresConduite; return $this; }

    public function getPrix(): int { return $this->prix; }
    public function setPrix(int $prix): static { $this->prix = $prix; return $this; }

    public function getPrixHeureSupConduite(): int { return $this->prixHeureSupConduite; }
    public function setPrixHeureSupConduite(int $prixHeureSupConduite): static { $this->prixHeureSupConduite = $prixHeureSupConduite; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
