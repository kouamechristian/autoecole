<?php

namespace App\Entity;

use App\Enum\StatutInscription;
use App\Repository\InscriptionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: InscriptionRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Inscription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Agence $agence = null;

    #[ORM\ManyToOne(inversedBy: 'inscriptions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Eleve $eleve = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Forfait $forfait = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $dateInscription = null;

    /** Montant total dû en FCFA (prix du forfait au moment de l'inscription). */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $montantTotal = 0;

    /** Remise en FCFA. */
    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $remise = 0;

    /** Remise du référentiel appliquée (pour traçabilité). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Remise $remiseAppliquee = null;

    /** Une remise saisie par une secrétaire doit être validée par le gérant avant d'être déduite. */
    #[ORM\Column(options: ['default' => true])]
    private bool $remiseValidee = true;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $remiseValideePar = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $heuresCodeRestantes = 0;

    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $heuresConduiteRestantes = 0;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $creePar = null;

    #[ORM\Column(length: 20, enumType: StatutInscription::class)]
    private StatutInscription $statut = StatutInscription::EN_COURS;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Utilisateur $moniteurReferent = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, Seance>
     */
    #[ORM\OneToMany(targetEntity: Seance::class, mappedBy: 'inscription', orphanRemoval: true)]
    #[ORM\OrderBy(['debut' => 'ASC'])]
    private Collection $seances;

    /**
     * @var Collection<int, Paiement>
     */
    #[ORM\OneToMany(targetEntity: Paiement::class, mappedBy: 'inscription')]
    #[ORM\OrderBy(['datePaiement' => 'ASC'])]
    private Collection $paiements;

    /**
     * @var Collection<int, Examen>
     */
    #[ORM\OneToMany(targetEntity: Examen::class, mappedBy: 'inscription', orphanRemoval: true)]
    #[ORM\OrderBy(['dateExamen' => 'ASC'])]
    private Collection $examens;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->dateInscription = new \DateTimeImmutable('today');
        $this->seances = new ArrayCollection();
        $this->paiements = new ArrayCollection();
        $this->examens = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /** Montant net à payer (total - remise validée), en FCFA. */
    public function getMontantNet(): int
    {
        return max(0, $this->montantTotal - $this->getRemiseEffective());
    }

    /** Remise réellement déduite : 0 tant qu'elle attend la validation du gérant. */
    public function getRemiseEffective(): int
    {
        return $this->remiseValidee ? $this->remise : 0;
    }

    public function isRemiseEnAttente(): bool
    {
        return $this->remise > 0 && !$this->remiseValidee;
    }

    /** Initialise prix, remise et heures depuis le forfait choisi. */
    public function appliquerForfait(Forfait $forfait, ?Remise $remise, bool $remiseValidee): static
    {
        $this->forfait = $forfait;
        $this->montantTotal = $forfait->getPrix();
        $this->heuresCodeRestantes = $forfait->getNbHeuresCode();
        $this->heuresConduiteRestantes = $forfait->getNbHeuresConduite();
        $this->remiseAppliquee = $remise;
        $this->remise = $remise?->calculerMontant($forfait->getPrix()) ?? 0;
        $this->remiseValidee = 0 === $this->remise || $remiseValidee;

        return $this;
    }

    /** Somme des paiements encaissés, en FCFA. */
    public function getMontantPaye(): int
    {
        $total = 0;
        foreach ($this->paiements as $paiement) {
            if (!$paiement->isAnnule()) {
                $total += $paiement->getMontant();
            }
        }

        return $total;
    }

    /** Reste à payer, en FCFA. */
    public function getResteAPayer(): int
    {
        return max(0, $this->getMontantNet() - $this->getMontantPaye());
    }

    public function getId(): ?int { return $this->id; }

    public function getAgence(): ?Agence { return $this->agence; }
    public function setAgence(?Agence $agence): static { $this->agence = $agence; return $this; }

    public function getEleve(): ?Eleve { return $this->eleve; }
    public function setEleve(?Eleve $eleve): static { $this->eleve = $eleve; return $this; }

    public function getForfait(): ?Forfait { return $this->forfait; }
    public function setForfait(?Forfait $forfait): static { $this->forfait = $forfait; return $this; }

    public function getDateInscription(): ?\DateTimeImmutable { return $this->dateInscription; }
    public function setDateInscription(?\DateTimeImmutable $dateInscription): static { $this->dateInscription = $dateInscription ?? new \DateTimeImmutable('today'); return $this; }

    public function getMontantTotal(): int { return $this->montantTotal; }
    public function setMontantTotal(int $montantTotal): static { $this->montantTotal = $montantTotal; return $this; }

    public function getRemise(): int { return $this->remise; }
    public function setRemise(int $remise): static { $this->remise = $remise; return $this; }

    public function getRemiseAppliquee(): ?Remise { return $this->remiseAppliquee; }
    public function setRemiseAppliquee(?Remise $remiseAppliquee): static { $this->remiseAppliquee = $remiseAppliquee; return $this; }

    public function isRemiseValidee(): bool { return $this->remiseValidee; }
    public function setRemiseValidee(bool $remiseValidee): static { $this->remiseValidee = $remiseValidee; return $this; }

    public function getRemiseValideePar(): ?Utilisateur { return $this->remiseValideePar; }
    public function setRemiseValideePar(?Utilisateur $remiseValideePar): static { $this->remiseValideePar = $remiseValideePar; return $this; }

    public function getHeuresCodeRestantes(): int { return $this->heuresCodeRestantes; }
    public function setHeuresCodeRestantes(int $heuresCodeRestantes): static { $this->heuresCodeRestantes = $heuresCodeRestantes; return $this; }

    public function getHeuresConduiteRestantes(): int { return $this->heuresConduiteRestantes; }
    public function setHeuresConduiteRestantes(int $heuresConduiteRestantes): static { $this->heuresConduiteRestantes = $heuresConduiteRestantes; return $this; }

    public function getCreePar(): ?Utilisateur { return $this->creePar; }
    public function setCreePar(?Utilisateur $creePar): static { $this->creePar = $creePar; return $this; }

    public function getStatut(): StatutInscription { return $this->statut; }
    public function setStatut(StatutInscription $statut): static { $this->statut = $statut; return $this; }

    public function getMoniteurReferent(): ?Utilisateur { return $this->moniteurReferent; }
    public function setMoniteurReferent(?Utilisateur $moniteurReferent): static { $this->moniteurReferent = $moniteurReferent; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    /**
     * @return Collection<int, Seance>
     */
    public function getSeances(): Collection { return $this->seances; }

    public function addSeance(Seance $seance): static
    {
        if (!$this->seances->contains($seance)) {
            $this->seances->add($seance);
            $seance->setInscription($this);
        }

        return $this;
    }

    public function removeSeance(Seance $seance): static
    {
        if ($this->seances->removeElement($seance) && $seance->getInscription() === $this) {
            $seance->setInscription(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, Paiement>
     */
    public function getPaiements(): Collection { return $this->paiements; }

    public function addPaiement(Paiement $paiement): static
    {
        if (!$this->paiements->contains($paiement)) {
            $this->paiements->add($paiement);
            $paiement->setInscription($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Examen>
     */
    public function getExamens(): Collection { return $this->examens; }

    public function addExamen(Examen $examen): static
    {
        if (!$this->examens->contains($examen)) {
            $this->examens->add($examen);
            $examen->setInscription($this);
        }

        return $this;
    }

    public function removeExamen(Examen $examen): static
    {
        if ($this->examens->removeElement($examen) && $examen->getInscription() === $this) {
            $examen->setInscription(null);
        }

        return $this;
    }
}
