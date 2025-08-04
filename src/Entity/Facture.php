<?php

namespace App\Entity;

use App\Repository\FactureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FactureRepository::class)]
class Facture
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $numeroFacture = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateEmission = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateEcheance = null;

    #[ORM\Column(length: 50)]
    private ?string $statut = null; // en_attente, payee, partiellement_payee, en_retard, annulee

    #[ORM\Column(type: Types::JSON)]
    private array $lignes = [];

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantHt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private ?string $tauxTva = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTva = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTtc = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $montantPaye = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $montantRestant = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $datePaiement = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $moyenPaiement = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $conditionsGenerales = null;

    #[ORM\ManyToOne(inversedBy: 'factures')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Client $client = null;

    #[ORM\ManyToOne(inversedBy: 'factures')]
    private ?Projet $projet = null;

    #[ORM\ManyToOne(inversedBy: 'factures')]
    private ?Devis $devis = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->dateEmission = new \DateTime();
        $this->dateEcheance = (new \DateTime())->add(new \DateInterval('P30D')); // Échéance 30 jours
        $this->statut = 'en_attente';
        $this->tauxTva = '20.00';
        $this->montantPaye = '0.00';
        $this->lignes = [];
        $this->generateNumeroFacture();
    }

    private function generateNumeroFacture(): void
    {
        $this->numeroFacture = 'FA-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroFacture(): ?string
    {
        return $this->numeroFacture;
    }

    public function setNumeroFacture(string $numeroFacture): static
    {
        $this->numeroFacture = $numeroFacture;
        return $this;
    }

    public function getDateEmission(): ?\DateTimeInterface
    {
        return $this->dateEmission;
    }

    public function setDateEmission(\DateTimeInterface $dateEmission): static
    {
        $this->dateEmission = $dateEmission;
        return $this;
    }

    public function getDateEcheance(): ?\DateTimeInterface
    {
        return $this->dateEcheance;
    }

    public function setDateEcheance(\DateTimeInterface $dateEcheance): static
    {
        $this->dateEcheance = $dateEcheance;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    public function getLignes(): array
    {
        return $this->lignes;
    }

    public function setLignes(array $lignes): static
    {
        $this->lignes = $lignes;
        $this->calculerMontants();
        return $this;
    }

    public function addLigne(string $description, float $quantite, float $prixUnitaire): static
    {
        $this->lignes[] = [
            'id' => uniqid(),
            'description' => $description,
            'quantite' => $quantite,
            'prix_unitaire' => $prixUnitaire,
            'total' => $quantite * $prixUnitaire
        ];
        $this->calculerMontants();
        return $this;
    }

    public function removeLigne(string $ligneId): static
    {
        $this->lignes = array_filter($this->lignes, fn($ligne) => $ligne['id'] !== $ligneId);
        $this->lignes = array_values($this->lignes);
        $this->calculerMontants();
        return $this;
    }

    private function calculerMontants(): void
    {
        $montantHt = 0;
        foreach ($this->lignes as $ligne) {
            $montantHt += $ligne['total'];
        }

        $this->montantHt = (string) $montantHt;
        $this->montantTva = (string) ($montantHt * (float) $this->tauxTva / 100);
        $this->montantTtc = (string) ($montantHt + (float) $this->montantTva);
        $this->calculerMontantRestant();
    }

    private function calculerMontantRestant(): void
    {
        $this->montantRestant = (string) ((float) $this->montantTtc - (float) ($this->montantPaye ?? '0.00'));
    }

    public function getMontantHt(): ?string
    {
        return $this->montantHt;
    }

    public function setMontantHt(string $montantHt): static
    {
        $this->montantHt = $montantHt;
        return $this;
    }

    public function getTauxTva(): ?string
    {
        return $this->tauxTva;
    }

    public function setTauxTva(string $tauxTva): static
    {
        $this->tauxTva = $tauxTva;
        $this->calculerMontants();
        return $this;
    }

    public function getMontantTva(): ?string
    {
        return $this->montantTva;
    }

    public function setMontantTva(string $montantTva): static
    {
        $this->montantTva = $montantTva;
        return $this;
    }

    public function getMontantTtc(): ?string
    {
        return $this->montantTtc;
    }

    public function setMontantTtc(string $montantTtc): static
    {
        $this->montantTtc = $montantTtc;
        return $this;
    }

    public function getMontantPaye(): ?string
    {
        return $this->montantPaye;
    }

    public function setMontantPaye(?string $montantPaye): static
    {
        $this->montantPaye = $montantPaye ?? '0.00';
        $this->calculerMontantRestant();
        $this->updateStatutPaiement();
        return $this;
    }

    public function getMontantRestant(): ?string
    {
        return $this->montantRestant;
    }

    public function setMontantRestant(?string $montantRestant): static
    {
        $this->montantRestant = $montantRestant;
        return $this;
    }

    public function getDatePaiement(): ?\DateTimeInterface
    {
        return $this->datePaiement;
    }

    public function setDatePaiement(?\DateTimeInterface $datePaiement): static
    {
        $this->datePaiement = $datePaiement;
        return $this;
    }

    public function getMoyenPaiement(): ?string
    {
        return $this->moyenPaiement;
    }

    public function setMoyenPaiement(?string $moyenPaiement): static
    {
        $this->moyenPaiement = $moyenPaiement;
        return $this;
    }

    private function updateStatutPaiement(): void
    {
        $montantPaye = (float) ($this->montantPaye ?? '0.00');
        $montantTtc = (float) $this->montantTtc;

        if ($montantPaye >= $montantTtc) {
            $this->statut = 'payee';
            $this->datePaiement = new \DateTime();
        } elseif ($montantPaye > 0) {
            $this->statut = 'partiellement_payee';
        } elseif ($this->dateEcheance < new \DateTime()) {
            $this->statut = 'en_retard';
        } else {
            $this->statut = 'en_attente';
        }
    }

    public function addPaiement(float $montant, ?string $moyenPaiement = null): static
    {
        $nouveauMontantPaye = (float) ($this->montantPaye ?? '0.00') + $montant;
        $this->setMontantPaye((string) $nouveauMontantPaye);
        
        if ($moyenPaiement) {
            $this->setMoyenPaiement($moyenPaiement);
        }

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;
        return $this;
    }

    public function getConditionsGenerales(): ?string
    {
        return $this->conditionsGenerales;
    }

    public function setConditionsGenerales(?string $conditionsGenerales): static
    {
        $this->conditionsGenerales = $conditionsGenerales;
        return $this;
    }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(?Client $client): static
    {
        $this->client = $client;
        return $this;
    }

    public function getProjet(): ?Projet
    {
        return $this->projet;
    }

    public function setProjet(?Projet $projet): static
    {
        $this->projet = $projet;
        return $this;
    }

    public function getDevis(): ?Devis
    {
        return $this->devis;
    }

    public function setDevis(?Devis $devis): static
    {
        $this->devis = $devis;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function __toString(): string
    {
        return $this->numeroFacture ?? 'Nouvelle facture';
    }

    public function isEnRetard(): bool
    {
        return $this->dateEcheance < new \DateTime() && 
               !in_array($this->statut, ['payee', 'annulee']);
    }

    public function getStatutBadgeClass(): string
    {
        return match($this->statut) {
            'en_attente' => 'badge-warning',
            'payee' => 'badge-success',
            'partiellement_payee' => 'badge-info',
            'en_retard' => 'badge-danger',
            'annulee' => 'badge-secondary',
            default => 'badge-secondary'
        };
    }

    public function getPourcentagePaye(): int
    {
        if ((float) $this->montantTtc === 0) {
            return 0;
        }

        return (int) round(((float) ($this->montantPaye ?? '0.00') / (float) $this->montantTtc) * 100);
    }
}