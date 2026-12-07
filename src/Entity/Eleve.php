<?php

namespace App\Entity;

use App\Enum\Sexe;
use App\Enum\StatutParcours;
use App\Enum\TypeDocument;
use App\Repository\EleveRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EleveRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_eleve_nom', columns: ['nom', 'prenom'])]
#[UniqueEntity(fields: ['matricule'], message: 'Ce matricule est déjà attribué.')]
class Eleve
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Agence $agence = null;

    /** Généré automatiquement à la création : CODEAGENCE-ANNEE-SEQUENCE (ex. AG01-2026-0001). */
    #[ORM\Column(length: 30, unique: true)]
    private ?string $matricule = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private ?string $nom = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    private ?string $prenom = null;

    #[ORM\Column(length: 1, enumType: Sexe::class)]
    #[Assert\NotNull(message: 'Indiquez le sexe.')]
    private ?Sexe $sexe = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Indiquez la date de naissance.')]
    #[Assert\LessThan('today', message: 'La date de naissance doit être dans le passé.')]
    private ?\DateTimeImmutable $dateNaissance = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lieuNaissance = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank]
    private ?string $telephone = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    private ?string $email = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $adresse = null;

    /** Ex. CNI, passeport, attestation d'identité, carte consulaire. */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $typePiece = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $numeroPiece = null;

    /** Chemin relatif au dossier d'upload (hors public/). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    #[Assert\NotNull(message: 'Choisissez la catégorie de permis.')]
    private ?CategoriePermis $categoriePermis = null;

    #[ORM\Column(length: 30, enumType: StatutParcours::class, options: ['default' => 'inscrit'])]
    private StatutParcours $statutParcours = StatutParcours::INSCRIT;

    /**
     * @var Collection<int, Document>
     */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'eleve', orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $documents;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, Inscription>
     */
    #[ORM\OneToMany(targetEntity: Inscription::class, mappedBy: 'eleve')]
    #[ORM\OrderBy(['dateInscription' => 'DESC'])]
    private Collection $inscriptions;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->inscriptions = new ArrayCollection();
        $this->documents = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->getNomComplet().' ('.$this->matricule.')';
    }

    public function getNomComplet(): string
    {
        return trim(mb_strtoupper((string) $this->nom).' '.$this->prenom);
    }

    public function getAge(?\DateTimeInterface $date = null): ?int
    {
        return $this->dateNaissance?->diff($date ?? new \DateTimeImmutable('today'))->y;
    }

    /** Vrai si l'élève n'a pas l'âge minimum de sa catégorie de permis. */
    public function estSousAgeMinimum(): bool
    {
        return null !== $this->categoriePermis && null !== $this->getAge()
            && $this->getAge() < $this->categoriePermis->getAgeMinimum();
    }

    /** @return list<TypeDocument> Pièces obligatoires absentes du dossier. */
    public function getPiecesManquantes(): array
    {
        $presents = [];
        foreach ($this->documents as $document) {
            $presents[$document->getType()->value] = true;
        }

        return array_values(array_filter(TypeDocument::requis(), fn (TypeDocument $t) => !isset($presents[$t->value])));
    }

    /** @return list<TypeDocument> Pièces obligatoires fournies mais pas encore validées. */
    public function getPiecesNonValidees(): array
    {
        $etat = [];
        foreach ($this->documents as $document) {
            $etat[$document->getType()->value] = ($etat[$document->getType()->value] ?? false) || $document->isValide();
        }

        return array_values(array_filter(TypeDocument::requis(), fn (TypeDocument $t) => isset($etat[$t->value]) && !$etat[$t->value]));
    }

    public function getInscriptionCourante(): ?Inscription
    {
        return $this->inscriptions->first() ?: null;
    }

    public function getId(): ?int { return $this->id; }

    public function getAgence(): ?Agence { return $this->agence; }
    public function setAgence(?Agence $agence): static { $this->agence = $agence; return $this; }

    public function getMatricule(): ?string { return $this->matricule; }
    public function setMatricule(string $matricule): static { $this->matricule = $matricule; return $this; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): static { $this->nom = $nom; return $this; }

    public function getPrenom(): ?string { return $this->prenom; }
    public function setPrenom(?string $prenom): static { $this->prenom = $prenom; return $this; }

    public function getSexe(): ?Sexe { return $this->sexe; }
    public function setSexe(?Sexe $sexe): static { $this->sexe = $sexe; return $this; }

    public function getDateNaissance(): ?\DateTimeImmutable { return $this->dateNaissance; }
    public function setDateNaissance(?\DateTimeImmutable $dateNaissance): static { $this->dateNaissance = $dateNaissance; return $this; }

    public function getLieuNaissance(): ?string { return $this->lieuNaissance; }
    public function setLieuNaissance(?string $lieuNaissance): static { $this->lieuNaissance = $lieuNaissance; return $this; }

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $telephone): static { $this->telephone = $telephone; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email; return $this; }

    public function getAdresse(): ?string { return $this->adresse; }
    public function setAdresse(?string $adresse): static { $this->adresse = $adresse; return $this; }

    public function getTypePiece(): ?string { return $this->typePiece; }
    public function setTypePiece(?string $typePiece): static { $this->typePiece = $typePiece; return $this; }

    public function getNumeroPiece(): ?string { return $this->numeroPiece; }
    public function setNumeroPiece(?string $numeroPiece): static { $this->numeroPiece = $numeroPiece; return $this; }

    public function getPhoto(): ?string { return $this->photo; }
    public function setPhoto(?string $photo): static { $this->photo = $photo; return $this; }

    public function getCategoriePermis(): ?CategoriePermis { return $this->categoriePermis; }
    public function setCategoriePermis(?CategoriePermis $categoriePermis): static { $this->categoriePermis = $categoriePermis; return $this; }

    public function getStatutParcours(): StatutParcours { return $this->statutParcours; }
    public function setStatutParcours(StatutParcours $statutParcours): static { $this->statutParcours = $statutParcours; return $this; }

    /**
     * @return Collection<int, Document>
     */
    public function getDocuments(): Collection { return $this->documents; }

    public function addDocument(Document $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setEleve($this);
        }

        return $this;
    }

    public function removeDocument(Document $document): static
    {
        $this->documents->removeElement($document);

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    /**
     * @return Collection<int, Inscription>
     */
    public function getInscriptions(): Collection { return $this->inscriptions; }
}
