<?php

namespace App\Entity;

use App\Repository\DevisRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DevisRepository::class)]
class Devis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $numeroDevis = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateEmission = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateValidite = null;

    #[ORM\Column(length: 50)]
    private ?string $statut = null; // en_attente, accepte, refuse, expire

    #[ORM\Column(type: Types::JSON)]
    private array $lignes = []; // Lignes du devis avec description, quantité, prix unitaire

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantHt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private ?string $tauxTva = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTva = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTtc = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $conditionsGenerales = null;

    #[ORM\ManyToOne(inversedBy: 'devis')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Client $client = null;

    #[ORM\ManyToOne(inversedBy: 'devis')]
    private ?Projet $projet = null;

    #[ORM\OneToMany(mappedBy: 'devis', targetEntity: Facture::class)]
    private Collection $factures;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->factures = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->dateEmission = new \DateTime();
        $this->dateValidite = (new \DateTime())->add(new \DateInterval('P30D')); // Valide 30 jours
        $this->statut = 'en_attente';
        $this->tauxTva = '20.00';
        $this->lignes = [];
        $this->generateNumeroDevis();
    }

    private function generateNumeroDevis(): void
    {
        $this->numeroDevis = 'DV-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroDevis(): ?string
    {
        return $this->numeroDevis;
    }

    public function setNumeroDevis(string $numeroDevis): static
    {
        $this->numeroDevis = $numeroDevis;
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

    public function getDateValidite(): ?\DateTimeInterface
    {
        return $this->dateValidite;
    }

    public function setDateValidite(\DateTimeInterface $dateValidite): static
    {
        $this->dateValidite = $dateValidite;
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
        $this->lignes = array_values($this->lignes); // Réindexer le tableau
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

    /**
     * @return Collection<int, Facture>
     */
    public function getFactures(): Collection
    {
        return $this->factures;
    }

    public function addFacture(Facture $facture): static
    {
        if (!$this->factures->contains($facture)) {
            $this->factures->add($facture);
            $facture->setDevis($this);
        }

        return $this;
    }

    public function removeFacture(Facture $facture): static
    {
        if ($this->factures->removeElement($facture)) {
            if ($facture->getDevis() === $this) {
                $facture->setDevis(null);
            }
        }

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
        return $this->numeroDevis ?? 'Nouveau devis';
    }

    public function isExpire(): bool
    {
        return $this->dateValidite < new \DateTime() && $this->statut === 'en_attente';
    }

    public function getStatutBadgeClass(): string
    {
        return match($this->statut) {
            'en_attente' => 'badge-warning',
            'accepte' => 'badge-success',
            'refuse' => 'badge-danger',
            'expire' => 'badge-secondary',
            default => 'badge-secondary'
        };
    }

    public function canBeFactured(): bool
    {
        return $this->statut === 'accepte';
    }
}