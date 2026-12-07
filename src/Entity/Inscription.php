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

    /** Montant net à payer (total - remise), en FCFA. */
    public function getMontantNet(): int
    {
        return max(0, $this->montantTotal - $this->remise);
    }

    /** Somme des paiements encaissés, en FCFA. */
    public function getMontantPaye(): int
    {
        $total = 0;
        foreach ($this->paiements as $paiement) {
            $total += $paiement->getMontant();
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
    public function setDateInscription(\DateTimeImmutable $dateInscription): static { $this->dateInscription = $dateInscription; return $this; }

    public function getMontantTotal(): int { return $this->montantTotal; }
    public function setMontantTotal(int $montantTotal): static { $this->montantTotal = $montantTotal; return $this; }

    public function getRemise(): int { return $this->remise; }
    public function setRemise(int $remise): static { $this->remise = $remise; return $this; }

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
