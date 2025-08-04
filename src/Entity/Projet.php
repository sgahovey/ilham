<?php

namespace App\Entity;

use App\Repository\ProjetRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjetRepository::class)]
class Projet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 50)]
    private ?string $statut = null; // attente, en_cours, attente_validation, termine, annule

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $budget = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateDebut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateFin = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateFinPrevue = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $checklist = null; // Liste de tâches personnalisables

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $fichiers = null; // Fichiers uploadés

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $brief = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $progression = null; // Pourcentage de 0 à 100

    #[ORM\ManyToOne(inversedBy: 'projets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Client $client = null;

    #[ORM\ManyToOne(inversedBy: 'projets')]
    private ?User $assignedTo = null;

    #[ORM\ManyToOne(inversedBy: 'projets')]
    private ?Collaborateur $collaborateur = null;

    #[ORM\OneToMany(mappedBy: 'projet', targetEntity: Devis::class)]
    private Collection $devis;

    #[ORM\OneToMany(mappedBy: 'projet', targetEntity: Facture::class)]
    private Collection $factures;

    #[ORM\OneToMany(mappedBy: 'projet', targetEntity: ProjetFichier::class, orphanRemoval: true)]
    private Collection $projetFichiers;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->devis = new ArrayCollection();
        $this->factures = new ArrayCollection();
        $this->projetFichiers = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->statut = 'attente';
        $this->progression = 0;
        $this->checklist = [];
        $this->fichiers = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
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

    public function getBudget(): ?string
    {
        return $this->budget;
    }

    public function setBudget(?string $budget): static
    {
        $this->budget = $budget;
        return $this;
    }

    public function getDateDebut(): ?\DateTimeInterface
    {
        return $this->dateDebut;
    }

    public function setDateDebut(?\DateTimeInterface $dateDebut): static
    {
        $this->dateDebut = $dateDebut;
        return $this;
    }

    public function getDateFin(): ?\DateTimeInterface
    {
        return $this->dateFin;
    }

    public function setDateFin(?\DateTimeInterface $dateFin): static
    {
        $this->dateFin = $dateFin;
        return $this;
    }

    public function getDateFinPrevue(): ?\DateTimeInterface
    {
        return $this->dateFinPrevue;
    }

    public function setDateFinPrevue(?\DateTimeInterface $dateFinPrevue): static
    {
        $this->dateFinPrevue = $dateFinPrevue;
        return $this;
    }

    public function getChecklist(): ?array
    {
        return $this->checklist;
    }

    public function setChecklist(?array $checklist): static
    {
        $this->checklist = $checklist;
        return $this;
    }

    public function addChecklistItem(string $item, bool $completed = false): static
    {
        $checklist = $this->checklist ?? [];
        $checklist[] = [
            'id' => uniqid(),
            'text' => $item,
            'completed' => $completed,
            'created_at' => (new \DateTime())->format('Y-m-d H:i:s')
        ];
        $this->checklist = $checklist;
        return $this;
    }

    public function completeChecklistItem(string $itemId): static
    {
        $checklist = $this->checklist ?? [];
        foreach ($checklist as &$item) {
            if ($item['id'] === $itemId) {
                $item['completed'] = true;
                $item['completed_at'] = (new \DateTime())->format('Y-m-d H:i:s');
                break;
            }
        }
        $this->checklist = $checklist;
        return $this;
    }

    public function getChecklistProgression(): int
    {
        $checklist = $this->checklist ?? [];
        if (empty($checklist)) {
            return 0;
        }

        $completed = array_filter($checklist, fn($item) => $item['completed'] ?? false);
        return (int) round((count($completed) / count($checklist)) * 100);
    }

    public function getFichiers(): ?array
    {
        return $this->fichiers;
    }

    public function setFichiers(?array $fichiers): static
    {
        $this->fichiers = $fichiers;
        return $this;
    }

    public function addFichier(string $filename, string $originalName, string $type): static
    {
        $fichiers = $this->fichiers ?? [];
        $fichiers[] = [
            'id' => uniqid(),
            'filename' => $filename,
            'original_name' => $originalName,
            'type' => $type,
            'uploaded_at' => (new \DateTime())->format('Y-m-d H:i:s')
        ];
        $this->fichiers = $fichiers;
        return $this;
    }

    public function getBrief(): ?string
    {
        return $this->brief;
    }

    public function setBrief(?string $brief): static
    {
        $this->brief = $brief;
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

    public function getProgression(): ?int
    {
        return $this->progression;
    }

    public function setProgression(?int $progression): static
    {
        $this->progression = max(0, min(100, $progression)); // Entre 0 et 100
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

    public function getAssignedTo(): ?User
    {
        return $this->assignedTo;
    }

    public function setAssignedTo(?User $assignedTo): static
    {
        $this->assignedTo = $assignedTo;
        return $this;
    }

    public function getCollaborateur(): ?Collaborateur
    {
        return $this->collaborateur;
    }

    public function setCollaborateur(?Collaborateur $collaborateur): static
    {
        $this->collaborateur = $collaborateur;
        return $this;
    }

    /**
     * @return Collection<int, Devis>
     */
    public function getDevis(): Collection
    {
        return $this->devis;
    }

    public function addDevis(Devis $devis): static
    {
        if (!$this->devis->contains($devis)) {
            $this->devis->add($devis);
            $devis->setProjet($this);
        }

        return $this;
    }

    public function removeDevis(Devis $devis): static
    {
        if ($this->devis->removeElement($devis)) {
            if ($devis->getProjet() === $this) {
                $devis->setProjet(null);
            }
        }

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
            $facture->setProjet($this);
        }

        return $this;
    }

    public function removeFacture(Facture $facture): static
    {
        if ($this->factures->removeElement($facture)) {
            if ($facture->getProjet() === $this) {
                $facture->setProjet(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ProjetFichier>
     */
    public function getProjetFichiers(): Collection
    {
        return $this->projetFichiers;
    }

    public function addProjetFichier(ProjetFichier $projetFichier): static
    {
        if (!$this->projetFichiers->contains($projetFichier)) {
            $this->projetFichiers->add($projetFichier);
            $projetFichier->setProjet($this);
        }

        return $this;
    }

    public function removeProjetFichier(ProjetFichier $projetFichier): static
    {
        if ($this->projetFichiers->removeElement($projetFichier)) {
            if ($projetFichier->getProjet() === $this) {
                $projetFichier->setProjet(null);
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
        return $this->nom;
    }

    public function getStatutBadgeClass(): string
    {
        return match($this->statut) {
            'attente' => 'badge-warning',
            'en_cours' => 'badge-primary',
            'attente_validation' => 'badge-info',
            'termine' => 'badge-success',
            'annule' => 'badge-danger',
            default => 'badge-secondary'
        };
    }

    public function isRetard(): bool
    {
        if (!$this->dateFinPrevue || $this->statut === 'termine') {
            return false;
        }

        return $this->dateFinPrevue < new \DateTime();
    }

    public function getDureeEstimee(): ?int
    {
        if (!$this->dateDebut || !$this->dateFinPrevue) {
            return null;
        }

        return $this->dateDebut->diff($this->dateFinPrevue)->days;
    }
}