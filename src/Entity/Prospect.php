<?php

namespace App\Entity;

use App\Enum\SourceProspect;
use App\Enum\StatutProspect;
use App\Repository\ProspectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Prospect / préinscription : personne intéressée, pas encore élève.
 */
#[ORM\Entity(repositoryClass: ProspectRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_prospect_statut', columns: ['statut'])]
class Prospect
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Agence $agence = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez le nom.')]
    #[Assert\Length(max: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Indiquez le(s) prénom(s).')]
    #[Assert\Length(max: 150)]
    private ?string $prenom = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank(message: 'Indiquez un numéro de téléphone.')]
    #[Assert\Regex('/^[+0-9 ().-]{8,20}$/', message: 'Numéro de téléphone invalide.')]
    private ?string $telephone = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email(message: 'Adresse e-mail invalide.')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * Permis souhaités (un prospect peut en viser plusieurs, ex. A et B).
     *
     * @var Collection<int, CategoriePermis>
     */
    #[ORM\ManyToMany(targetEntity: CategoriePermis::class)]
    #[ORM\JoinTable(name: 'prospect_categorie_permis')]
    #[ORM\OrderBy(['code' => 'ASC'])]
    private Collection $categoriesPermis;

    /**
     * Formules souhaitées : au plus une par permis (ex. « Permis A – Moto » et « Permis B – Confort »).
     *
     * @var Collection<int, Forfait>
     */
    #[ORM\ManyToMany(targetEntity: Forfait::class)]
    #[ORM\JoinTable(name: 'prospect_forfait')]
    private Collection $forfaits;

    #[ORM\Column(length: 20, enumType: SourceProspect::class)]
    private SourceProspect $source = SourceProspect::TELEPHONE;

    #[ORM\Column(length: 20, enumType: StatutProspect::class)]
    private StatutProspect $statut = StatutProspect::NOUVEAU;

    /** Journal des échanges : chaque note est préfixée de sa date et de son auteur. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateRappel = null;

    /** Élève créé lors de la conversion. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Eleve $eleve = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $creePar = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** Accès à « Mon espace » sur le site (créé à l'inscription en ligne ou par l'agence). */
    #[ORM\OneToOne(mappedBy: 'prospect')]
    private ?CompteCandidat $compte = null;

    /** @var Collection<int, Document> pièces déposées avant la création de l'élève */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'prospect')]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $documents;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->categoriesPermis = new ArrayCollection();
        $this->forfaits = new ArrayCollection();
        $this->documents = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getNomComplet(): string
    {
        return trim(mb_strtoupper((string) $this->nom).' '.$this->prenom);
    }

    /** Ajoute une note horodatée en tête du journal. */
    public function ajouterNote(string $texte, ?Utilisateur $auteur = null): static
    {
        $texte = trim($texte);
        if ('' === $texte) {
            return $this;
        }
        $entete = (new \DateTimeImmutable())->format('d/m/Y H:i').($auteur ? ' – '.$auteur->getNomComplet() : '');
        $this->notes = '['.$entete.'] '.$texte.($this->notes ? "\n".$this->notes : '');

        return $this;
    }

    /** Rappel prévu aujourd'hui ou en retard (prospect encore actif). */
    public function isRappelDu(): bool
    {
        return null !== $this->dateRappel
            && $this->dateRappel <= new \DateTimeImmutable('today')
            && !in_array($this->statut, [StatutProspect::INSCRIT, StatutProspect::PERDU], true);
    }

    public function getId(): ?int { return $this->id; }

    public function getAgence(): ?Agence { return $this->agence; }
    public function setAgence(?Agence $agence): static { $this->agence = $agence; return $this; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): static { $this->nom = null !== $nom ? trim($nom) : null; return $this; }

    public function getPrenom(): ?string { return $this->prenom; }
    public function setPrenom(?string $prenom): static { $this->prenom = null !== $prenom ? trim($prenom) : null; return $this; }

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $telephone): static { $this->telephone = null !== $telephone ? trim($telephone) : null; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email; return $this; }

    /** @return Collection<int, CategoriePermis> */
    public function getCategoriesPermis(): Collection { return $this->categoriesPermis; }

    public function addCategoriePermis(?CategoriePermis $categorie): static
    {
        if (null !== $categorie && !$this->categoriesPermis->contains($categorie)) {
            $this->categoriesPermis->add($categorie);
        }

        return $this;
    }

    public function removeCategoriePermis(CategoriePermis $categorie): static
    {
        $this->categoriesPermis->removeElement($categorie);

        return $this;
    }

    /** Codes des permis souhaités, ex. « A, B » (chaîne vide si aucun). */
    public function getCodesPermis(): string
    {
        $codes = $this->categoriesPermis->map(fn (CategoriePermis $c) => $c->getCode())->toArray();
        sort($codes);

        return implode(', ', $codes);
    }

    /**
     * Catégorie à reporter sur la fiche élève lors de la conversion : le premier permis souhaité
     * (ordre alphabétique des codes), à défaut celui de la première formule.
     */
    public function getCategoriePrincipale(): ?CategoriePermis
    {
        $categories = $this->categoriesPermis->toArray();
        foreach ($this->forfaits as $forfait) {
            $categories[] = $forfait->getCategoriePermis();
        }
        usort($categories, fn (CategoriePermis $a, CategoriePermis $b) => strcmp((string) $a->getCode(), (string) $b->getCode()));

        return $categories[0] ?? null;
    }

    /** @return Collection<int, Forfait> */
    public function getForfaits(): Collection { return $this->forfaits; }

    /** Ajoute une formule et coche son permis. */
    public function addForfait(?Forfait $forfait): static
    {
        if (null !== $forfait && !$this->forfaits->contains($forfait)) {
            $this->forfaits->add($forfait);
        }
        $this->addCategoriePermis($forfait?->getCategoriePermis());

        return $this;
    }

    public function removeForfait(Forfait $forfait): static
    {
        $this->forfaits->removeElement($forfait);

        return $this;
    }

    /** @return list<Forfait> formules triées par code de permis */
    public function getForfaitsTries(): array
    {
        $forfaits = $this->forfaits->toArray();
        usort($forfaits, fn (Forfait $a, Forfait $b) => strcmp((string) $a->getCategoriePermis()->getCode(), (string) $b->getCategoriePermis()->getCode()));

        return $forfaits;
    }

    /** Prix total des formules choisies, en FCFA. */
    public function getTotalForfaits(): int
    {
        return array_sum($this->forfaits->map(fn (Forfait $f) => $f->getPrix())->toArray());
    }

    /** Au plus une formule par permis. */
    #[Assert\Callback]
    public function validerForfaits(ExecutionContextInterface $context): void
    {
        $vus = [];
        foreach ($this->forfaits as $forfait) {
            $code = (string) $forfait->getCategoriePermis()->getCode();
            if (isset($vus[$code])) {
                $context->buildViolation('Choisissez une seule formule pour le permis {{ code }}.')
                    ->setParameter('{{ code }}', $code)->atPath('forfaits')->addViolation();

                return;
            }
            $vus[$code] = true;
        }
    }

    public function getSource(): SourceProspect { return $this->source; }
    public function setSource(SourceProspect $source): static { $this->source = $source; return $this; }

    public function getStatut(): StatutProspect { return $this->statut; }
    public function setStatut(StatutProspect $statut): static { $this->statut = $statut; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): static { $this->notes = $notes; return $this; }

    public function getDateRappel(): ?\DateTimeImmutable { return $this->dateRappel; }
    public function setDateRappel(?\DateTimeImmutable $dateRappel): static { $this->dateRappel = $dateRappel; return $this; }

    public function getEleve(): ?Eleve { return $this->eleve; }
    public function setEleve(?Eleve $eleve): static { $this->eleve = $eleve; return $this; }

    public function getCreePar(): ?Utilisateur { return $this->creePar; }
    public function setCreePar(?Utilisateur $creePar): static { $this->creePar = $creePar; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getCompte(): ?CompteCandidat { return $this->compte; }

    /** @return Collection<int, Document> */
    public function getDocuments(): Collection { return $this->documents; }
}
