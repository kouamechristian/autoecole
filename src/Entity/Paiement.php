<?php

namespace App\Entity;

use App\Enum\ModePaiement;
use App\Repository\PaiementRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PaiementRepository::class)]
#[ORM\Index(name: 'idx_paiement_date', columns: ['date_paiement'])]
#[UniqueEntity(fields: ['numeroRecu'], message: 'Ce numéro de reçu existe déjà.')]
class Paiement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Agence $agence = null;

    #[ORM\ManyToOne(inversedBy: 'paiements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Inscription $inscription = null;

    /** Montant en FCFA (entier). */
    #[ORM\Column]
    #[Assert\Positive]
    private int $montant = 0;

    #[ORM\Column]
    private ?\DateTimeImmutable $datePaiement = null;

    #[ORM\Column(length: 20, enumType: ModePaiement::class)]
    private ?ModePaiement $mode = null;

    /** Ex. numéro de transaction Mobile Money, n° de chèque, référence de virement. */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $numeroRecu = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $encaissePar = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->datePaiement = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getAgence(): ?Agence { return $this->agence; }
    public function setAgence(?Agence $agence): static { $this->agence = $agence; return $this; }

    public function getInscription(): ?Inscription { return $this->inscription; }
    public function setInscription(?Inscription $inscription): static { $this->inscription = $inscription; return $this; }

    public function getMontant(): int { return $this->montant; }
    public function setMontant(int $montant): static { $this->montant = $montant; return $this; }

    public function getDatePaiement(): ?\DateTimeImmutable { return $this->datePaiement; }
    public function setDatePaiement(\DateTimeImmutable $datePaiement): static { $this->datePaiement = $datePaiement; return $this; }

    public function getMode(): ?ModePaiement { return $this->mode; }
    public function setMode(ModePaiement $mode): static { $this->mode = $mode; return $this; }

    public function getReference(): ?string { return $this->reference; }
    public function setReference(?string $reference): static { $this->reference = $reference; return $this; }

    public function getNumeroRecu(): ?string { return $this->numeroRecu; }
    public function setNumeroRecu(string $numeroRecu): static { $this->numeroRecu = $numeroRecu; return $this; }

    public function getEncaissePar(): ?Utilisateur { return $this->encaissePar; }
    public function setEncaissePar(?Utilisateur $encaissePar): static { $this->encaissePar = $encaissePar; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
}
