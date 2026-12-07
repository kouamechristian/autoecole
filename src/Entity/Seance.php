<?php

namespace App\Entity;

use App\Enum\StatutSeance;
use App\Enum\TypeSeance;
use App\Repository\SeanceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SeanceRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_seance_debut', columns: ['debut'])]
class Seance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'seances')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Inscription $inscription = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Utilisateur $moniteur = null;

    #[ORM\Column(length: 20, enumType: TypeSeance::class)]
    private ?TypeSeance $type = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $debut = null;

    #[ORM\Column]
    #[Assert\GreaterThan(propertyPath: 'debut', message: 'La fin doit être postérieure au début.')]
    private ?\DateTimeImmutable $fin = null;

    #[ORM\Column(length: 20, enumType: StatutSeance::class)]
    private StatutSeance $statut = StatutSeance::PLANIFIEE;

    /** Immatriculation ou libellé du véhicule (référentiel véhicules prévu plus tard). */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $vehicule = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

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

    /** Durée en minutes. */
    public function getDureeMinutes(): int
    {
        if (!$this->debut || !$this->fin) {
            return 0;
        }

        return (int) (($this->fin->getTimestamp() - $this->debut->getTimestamp()) / 60);
    }

    public function getId(): ?int { return $this->id; }

    public function getInscription(): ?Inscription { return $this->inscription; }
    public function setInscription(?Inscription $inscription): static { $this->inscription = $inscription; return $this; }

    public function getMoniteur(): ?Utilisateur { return $this->moniteur; }
    public function setMoniteur(?Utilisateur $moniteur): static { $this->moniteur = $moniteur; return $this; }

    public function getType(): ?TypeSeance { return $this->type; }
    public function setType(TypeSeance $type): static { $this->type = $type; return $this; }

    public function getDebut(): ?\DateTimeImmutable { return $this->debut; }
    public function setDebut(\DateTimeImmutable $debut): static { $this->debut = $debut; return $this; }

    public function getFin(): ?\DateTimeImmutable { return $this->fin; }
    public function setFin(\DateTimeImmutable $fin): static { $this->fin = $fin; return $this; }

    public function getStatut(): StatutSeance { return $this->statut; }
    public function setStatut(StatutSeance $statut): static { $this->statut = $statut; return $this; }

    public function getVehicule(): ?string { return $this->vehicule; }
    public function setVehicule(?string $vehicule): static { $this->vehicule = $vehicule; return $this; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): static { $this->commentaire = $commentaire; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
