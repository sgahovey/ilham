<?php

namespace App\Entity;

use App\Repository\ProjetFichierRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjetFichierRepository::class)]
class ProjetFichier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nomOriginal = null;

    #[ORM\Column(length: 255)]
    private ?string $nomFichier = null;

    #[ORM\Column(length: 100)]
    private ?string $typeMime = null;

    #[ORM\Column(type: Types::INTEGER)]
    private ?int $taille = null;

    #[ORM\Column(length: 50)]
    private ?string $categorie = null; // brief, design, final, autre

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $estVisible = true;

    #[ORM\ManyToOne(inversedBy: 'projetFichiers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Projet $projet = null;

    #[ORM\ManyToOne]
    private ?User $uploadePar = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $dateUpload = null;

    public function __construct()
    {
        $this->dateUpload = new \DateTime();
        $this->categorie = 'autre';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomOriginal(): ?string
    {
        return $this->nomOriginal;
    }

    public function setNomOriginal(string $nomOriginal): static
    {
        $this->nomOriginal = $nomOriginal;
        return $this;
    }

    public function getNomFichier(): ?string
    {
        return $this->nomFichier;
    }

    public function setNomFichier(string $nomFichier): static
    {
        $this->nomFichier = $nomFichier;
        return $this;
    }

    public function getTypeMime(): ?string
    {
        return $this->typeMime;
    }

    public function setTypeMime(string $typeMime): static
    {
        $this->typeMime = $typeMime;
        return $this;
    }

    public function getTaille(): ?int
    {
        return $this->taille;
    }

    public function setTaille(int $taille): static
    {
        $this->taille = $taille;
        return $this;
    }

    public function getTailleFormatee(): string
    {
        $bytes = $this->taille;
        
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' B';
        }
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(string $categorie): static
    {
        $this->categorie = $categorie;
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

    public function isEstVisible(): bool
    {
        return $this->estVisible;
    }

    public function setEstVisible(bool $estVisible): static
    {
        $this->estVisible = $estVisible;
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

    public function getUploadePar(): ?User
    {
        return $this->uploadePar;
    }

    public function setUploadePar(?User $uploadePar): static
    {
        $this->uploadePar = $uploadePar;
        return $this;
    }

    public function getDateUpload(): ?\DateTimeInterface
    {
        return $this->dateUpload;
    }

    public function setDateUpload(\DateTimeInterface $dateUpload): static
    {
        $this->dateUpload = $dateUpload;
        return $this;
    }

    public function __toString(): string
    {
        return $this->nomOriginal ?? 'Fichier';
    }

    public function getExtension(): string
    {
        return pathinfo($this->nomOriginal, PATHINFO_EXTENSION);
    }

    public function getIconeType(): string
    {
        $extension = strtolower($this->getExtension());
        
        return match($extension) {
            'pdf' => 'fas fa-file-pdf text-danger',
            'doc', 'docx' => 'fas fa-file-word text-primary',
            'xls', 'xlsx' => 'fas fa-file-excel text-success',
            'ppt', 'pptx' => 'fas fa-file-powerpoint text-warning',
            'jpg', 'jpeg', 'png', 'gif', 'svg' => 'fas fa-file-image text-info',
            'mp4', 'avi', 'mov' => 'fas fa-file-video text-purple',
            'mp3', 'wav' => 'fas fa-file-audio text-orange',
            'zip', 'rar', '7z' => 'fas fa-file-archive text-secondary',
            default => 'fas fa-file text-muted'
        };
    }

    public function isImage(): bool
    {
        $extension = strtolower($this->getExtension());
        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp']);
    }

    public function getCategorieBadgeClass(): string
    {
        return match($this->categorie) {
            'brief' => 'badge-primary',
            'design' => 'badge-info',
            'final' => 'badge-success',
            'autre' => 'badge-secondary',
            default => 'badge-secondary'
        };
    }
}