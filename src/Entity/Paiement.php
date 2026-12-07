<?php

namespace App\Entity;

use App\Enum\ModePaiement;
use App\Repository\PaiementRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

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
    #[Assert\Positive(message: 'Le montant doit être supérieur à 0.')]
    private int $montant = 0;

    #[ORM\Column]
    private ?\DateTimeImmutable $datePaiement = null;

    #[ORM\Column(length: 20, enumType: ModePaiement::class)]
    #[Assert\NotNull(message: 'Choisissez le mode de paiement.')]
    private ?ModePaiement $mode = null;

    /** Ex. numéro de transaction Mobile Money, n° de chèque, référence de virement. */
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $reference = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $numeroRecu = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $encaissePar = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    /** Un paiement n'est jamais supprimé : il est annulé (gérant) et ne compte plus dans les totaux. */
    #[ORM\Column(options: ['default' => false])]
    private bool $annule = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $motifAnnulation = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Utilisateur $annulePar = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $annuleLe = null;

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
    public function setMontant(?int $montant): static { $this->montant = (int) $montant; return $this; }

    public function getDatePaiement(): ?\DateTimeImmutable { return $this->datePaiement; }
    public function setDatePaiement(?\DateTimeImmutable $datePaiement): static { $this->datePaiement = $datePaiement ?? new \DateTimeImmutable(); return $this; }

    public function getMode(): ?ModePaiement { return $this->mode; }
    public function setMode(?ModePaiement $mode): static { $this->mode = $mode; return $this; }

    public function getReference(): ?string { return $this->reference; }
    public function setReference(?string $reference): static { $this->reference = $reference; return $this; }

    public function getNumeroRecu(): ?string { return $this->numeroRecu; }
    public function setNumeroRecu(string $numeroRecu): static { $this->numeroRecu = $numeroRecu; return $this; }

    public function getEncaissePar(): ?Utilisateur { return $this->encaissePar; }
    public function setEncaissePar(?Utilisateur $encaissePar): static { $this->encaissePar = $encaissePar; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function isAnnule(): bool { return $this->annule; }
    public function getMotifAnnulation(): ?string { return $this->motifAnnulation; }
    public function getAnnulePar(): ?Utilisateur { return $this->annulePar; }
    public function getAnnuleLe(): ?\DateTimeImmutable { return $this->annuleLe; }

    public function annuler(string $motif, Utilisateur $par): static
    {
        $this->annule = true;
        $this->motifAnnulation = $motif;
        $this->annulePar = $par;
        $this->annuleLe = new \DateTimeImmutable();

        return $this;
    }

    #[Assert\Callback]
    public function valider(ExecutionContextInterface $context): void
    {
        if ($this->mode && ModePaiement::ESPECES !== $this->mode && '' === trim((string) $this->reference)) {
            $context->buildViolation('Indiquez la référence (n° de transaction, de chèque ou de virement).')
                ->atPath('reference')->addViolation();
        }
        if ($this->datePaiement && $this->datePaiement >= new \DateTimeImmutable('tomorrow')) {
            $context->buildViolation('La date de paiement ne peut pas être dans le futur.')->atPath('datePaiement')->addViolation();
        }
        // Nouveau paiement : contrôle fait avant son ajout à l'inscription, le reste n'inclut donc pas ce montant.
        if (null === $this->id && $this->inscription && $this->montant > $this->inscription->getResteAPayer()) {
            $context->buildViolation('Le montant dépasse le reste à payer ({{ reste }}).')
                ->setParameter('{{ reste }}', number_format($this->inscription->getResteAPayer(), 0, ',', ' ').' FCFA')
                ->atPath('montant')->addViolation();
        }
    }
}
