<?php

namespace App\Entity;

use App\Enum\TypeDocument;
use App\Repository\DocumentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pièce du dossier d'un élève. Le fichier est stocké hors du dossier public (var/uploads)
 * et servi par un contrôleur protégé.
 * Une pièce déposée en ligne avant l'inscription n'est rattachée qu'au prospect ; elle est rattachée
 * à l'élève lors de la conversion (et garde son lien au prospect).
 */
#[ORM\Entity(repositoryClass: DocumentRepository::class)]
class Document
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Eleve $eleve = null;

    #[ORM\ManyToOne(inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Prospect $prospect = null;

    /** Déposé par l'inscrit depuis « Mon espace » (et non par l'équipe). */
    #[ORM\Column(options: ['default' => false])]
    private bool $deposeEnLigne = false;

    #[ORM\Column(length: 30, enumType: TypeDocument::class)]
    private ?TypeDocument $type = null;

    /** Chemin relatif au dossier d'upload. */
    #[ORM\Column(length: 255)]
    private ?string $fichier = null;

    #[ORM\Column(length: 255)]
    private ?string $nomOriginal = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $mimeType = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $valide = false;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $dateDocument = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $ajoutePar = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $validePar = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->dateDocument = new \DateTimeImmutable('today');
    }

    public function estImage(): bool
    {
        return str_starts_with((string) $this->mimeType, 'image/');
    }

    public function getId(): ?int { return $this->id; }

    public function getAgence(): ?Agence { return $this->eleve?->getAgence() ?? $this->prospect?->getAgence(); }

    public function getProspect(): ?Prospect { return $this->prospect; }
    public function setProspect(?Prospect $prospect): static { $this->prospect = $prospect; return $this; }

    public function isDeposeEnLigne(): bool { return $this->deposeEnLigne; }
    public function setDeposeEnLigne(bool $enLigne): static { $this->deposeEnLigne = $enLigne; return $this; }

    public function getEleve(): ?Eleve { return $this->eleve; }
    public function setEleve(?Eleve $eleve): static { $this->eleve = $eleve; return $this; }

    public function getType(): ?TypeDocument { return $this->type; }
    public function setType(TypeDocument $type): static { $this->type = $type; return $this; }

    public function getFichier(): ?string { return $this->fichier; }
    public function setFichier(string $fichier): static { $this->fichier = $fichier; return $this; }

    public function getNomOriginal(): ?string { return $this->nomOriginal; }
    public function setNomOriginal(string $nomOriginal): static { $this->nomOriginal = $nomOriginal; return $this; }

    public function getMimeType(): ?string { return $this->mimeType; }
    public function setMimeType(?string $mimeType): static { $this->mimeType = $mimeType; return $this; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): static { $this->commentaire = $commentaire; return $this; }

    public function isValide(): bool { return $this->valide; }
    public function setValide(bool $valide): static { $this->valide = $valide; return $this; }

    public function getDateDocument(): ?\DateTimeImmutable { return $this->dateDocument; }
    public function setDateDocument(?\DateTimeImmutable $dateDocument): static { $this->dateDocument = $dateDocument ?? new \DateTimeImmutable('today'); return $this; }

    public function getAjoutePar(): ?Utilisateur { return $this->ajoutePar; }
    public function setAjoutePar(?Utilisateur $ajoutePar): static { $this->ajoutePar = $ajoutePar; return $this; }

    public function getValidePar(): ?Utilisateur { return $this->validePar; }
    public function setValidePar(?Utilisateur $validePar): static { $this->validePar = $validePar; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
}
