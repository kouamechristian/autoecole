<?php

namespace App\Entity;

use App\Enum\TypeRemise;
use App\Repository\RemiseRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Remise / promotion applicable à une inscription.
 */
#[ORM\Entity(repositoryClass: RemiseRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Remise
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Null = remise commune à toutes les agences. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Agence $agence = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    private ?string $libelle = null;

    #[ORM\Column(length: 20, enumType: TypeRemise::class)]
    #[Assert\NotNull]
    private ?TypeRemise $type = TypeRemise::POURCENTAGE;

    /** Pourcentage (0-100) ou montant en FCFA selon le type. */
    #[ORM\Column]
    #[Assert\Positive]
    private int $valeur = 0;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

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

    #[Assert\Callback]
    public function valider(ExecutionContextInterface $context): void
    {
        if (TypeRemise::POURCENTAGE === $this->type && $this->valeur > 100) {
            $context->buildViolation('Un pourcentage ne peut pas dépasser 100.')->atPath('valeur')->addViolation();
        }
        if ($this->dateDebut && $this->dateFin && $this->dateFin < $this->dateDebut) {
            $context->buildViolation('La date de fin doit être postérieure à la date de début.')->atPath('dateFin')->addViolation();
        }
    }

    public function __toString(): string
    {
        return $this->libelle.' ('.$this->getValeurLibelle().')';
    }

    public function getValeurLibelle(): string
    {
        return TypeRemise::POURCENTAGE === $this->type
            ? $this->valeur.' %'
            : number_format($this->valeur, 0, ',', ' ').' FCFA';
    }

    /** Montant de la remise en FCFA appliquée à un prix donné (arrondi à l'unité, jamais supérieur au prix). */
    public function calculerMontant(int $prix): int
    {
        $montant = TypeRemise::POURCENTAGE === $this->type
            ? (int) round($prix * $this->valeur / 100)
            : $this->valeur;

        return max(0, min($prix, $montant));
    }

    /** Remise active et dans sa période de validité à la date donnée. */
    public function estApplicable(?\DateTimeImmutable $date = null): bool
    {
        $date = ($date ?? new \DateTimeImmutable('today'))->setTime(0, 0);

        return $this->active
            && (null === $this->dateDebut || $this->dateDebut <= $date)
            && (null === $this->dateFin || $this->dateFin >= $date);
    }

    public function getId(): ?int { return $this->id; }

    public function getAgence(): ?Agence { return $this->agence; }
    public function setAgence(?Agence $agence): static { $this->agence = $agence; return $this; }

    public function getLibelle(): ?string { return $this->libelle; }
    public function setLibelle(string $libelle): static { $this->libelle = $libelle; return $this; }

    public function getType(): ?TypeRemise { return $this->type; }
    public function setType(TypeRemise $type): static { $this->type = $type; return $this; }

    public function getValeur(): int { return $this->valeur; }
    public function setValeur(int $valeur): static { $this->valeur = $valeur; return $this; }

    public function getDateDebut(): ?\DateTimeImmutable { return $this->dateDebut; }
    public function setDateDebut(?\DateTimeImmutable $dateDebut): static { $this->dateDebut = $dateDebut; return $this; }

    public function getDateFin(): ?\DateTimeImmutable { return $this->dateFin; }
    public function setDateFin(?\DateTimeImmutable $dateFin): static { $this->dateFin = $dateFin; return $this; }

    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
