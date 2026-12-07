<?php

namespace App\Entity;

use App\Enum\ResultatExamen;
use App\Enum\TypeExamen;
use App\Repository\ExamenRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ExamenRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Examen
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'examens')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Inscription $inscription = null;

    #[ORM\Column(length: 20, enumType: TypeExamen::class)]
    private ?TypeExamen $type = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateExamen = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $centre = null;

    #[ORM\Column(length: 20, enumType: ResultatExamen::class)]
    private ResultatExamen $resultat = ResultatExamen::EN_ATTENTE;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $observations = null;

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

    public function getId(): ?int { return $this->id; }

    public function getInscription(): ?Inscription { return $this->inscription; }
    public function setInscription(?Inscription $inscription): static { $this->inscription = $inscription; return $this; }

    public function getType(): ?TypeExamen { return $this->type; }
    public function setType(TypeExamen $type): static { $this->type = $type; return $this; }

    public function getDateExamen(): ?\DateTimeImmutable { return $this->dateExamen; }
    public function setDateExamen(\DateTimeImmutable $dateExamen): static { $this->dateExamen = $dateExamen; return $this; }

    public function getCentre(): ?string { return $this->centre; }
    public function setCentre(?string $centre): static { $this->centre = $centre; return $this; }

    public function getResultat(): ResultatExamen { return $this->resultat; }
    public function setResultat(ResultatExamen $resultat): static { $this->resultat = $resultat; return $this; }

    public function getObservations(): ?string { return $this->observations; }
    public function setObservations(?string $observations): static { $this->observations = $observations; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
