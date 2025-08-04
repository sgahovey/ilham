<?php

namespace App\Repository;

use App\Entity\ProjetFichier;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProjetFichier>
 */
class ProjetFichierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProjetFichier::class);
    }

    /**
     * Fichiers d'un projet
     */
    public function findByProjet(int $projetId): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.projet = :projetId')
            ->andWhere('f.estVisible = true')
            ->setParameter('projetId', $projetId)
            ->orderBy('f.dateUpload', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Fichiers par catégorie
     */
    public function findByCategorie(int $projetId, string $categorie): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.projet = :projetId')
            ->andWhere('f.categorie = :categorie')
            ->andWhere('f.estVisible = true')
            ->setParameter('projetId', $projetId)
            ->setParameter('categorie', $categorie)
            ->orderBy('f.dateUpload', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Fichiers uploadés par un utilisateur
     */
    public function findByUploader(int $userId): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.uploadePar = :userId')
            ->andWhere('f.estVisible = true')
            ->setParameter('userId', $userId)
            ->orderBy('f.dateUpload', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Fichiers récents
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.estVisible = true')
            ->orderBy('f.dateUpload', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Fichiers par type MIME
     */
    public function findByTypeMime(string $typeMime): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.typeMime LIKE :type')
            ->andWhere('f.estVisible = true')
            ->setParameter('type', $typeMime.'%')
            ->orderBy('f.dateUpload', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Images d'un projet
     */
    public function findImagesByProjet(int $projetId): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.projet = :projetId')
            ->andWhere('f.typeMime LIKE :image')
            ->andWhere('f.estVisible = true')
            ->setParameter('projetId', $projetId)
            ->setParameter('image', 'image/%')
            ->orderBy('f.dateUpload', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques des fichiers
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('f');

        // Statistiques par catégorie
        $categorieStats = $this->createQueryBuilder('f')
            ->select('f.categorie, COUNT(f.id) as count')
            ->andWhere('f.estVisible = true')
            ->groupBy('f.categorie')
            ->getQuery()
            ->getResult();

        // Taille totale des fichiers
        $tailleTotal = $this->createQueryBuilder('f')
            ->select('SUM(f.taille)')
            ->andWhere('f.estVisible = true')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Types de fichiers les plus utilisés
        $typeStats = $this->createQueryBuilder('f')
            ->select('f.typeMime, COUNT(f.id) as count')
            ->andWhere('f.estVisible = true')
            ->groupBy('f.typeMime')
            ->orderBy('count', 'DESC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        return [
            'total' => $qb->select('COUNT(f.id)')
                ->andWhere('f.estVisible = true')
                ->getQuery()
                ->getSingleScalarResult(),
            'taille_total' => (int) $tailleTotal,
            'taille_total_formatee' => $this->formatBytes((int) $tailleTotal),
            'categories' => $categorieStats,
            'types' => $typeStats
        ];
    }

    /**
     * Fichiers volumineux (>5MB)
     */
    public function findLargeFiles(int $sizeLimit = 5242880): array // 5MB
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.taille > :size')
            ->andWhere('f.estVisible = true')
            ->setParameter('size', $sizeLimit)
            ->orderBy('f.taille', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Fichiers par période
     */
    public function findByPeriod(\DateTime $dateDebut, \DateTime $dateFin): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.dateUpload BETWEEN :debut AND :fin')
            ->andWhere('f.estVisible = true')
            ->setParameter('debut', $dateDebut)
            ->setParameter('fin', $dateFin)
            ->orderBy('f.dateUpload', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche de fichiers
     */
    public function findBySearch(string $search): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.nomOriginal LIKE :search OR f.description LIKE :search')
            ->andWhere('f.estVisible = true')
            ->setParameter('search', '%'.$search.'%')
            ->orderBy('f.dateUpload', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Formater les bytes en unités lisibles
     */
    private function formatBytes(int $bytes): string
    {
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
}