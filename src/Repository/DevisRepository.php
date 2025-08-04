<?php

namespace App\Repository;

use App\Entity\Devis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Devis>
 */
class DevisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Devis::class);
    }

    /**
     * Devis par statut
     */
    public function findByStatut(string $statut): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('d.dateEmission', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Devis en attente
     */
    public function findEnAttente(): array
    {
        return $this->findByStatut('en_attente');
    }

    /**
     * Devis acceptés
     */
    public function findAcceptes(): array
    {
        return $this->findByStatut('accepte');
    }

    /**
     * Devis expirés
     */
    public function findExpires(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.dateValidite < :today')
            ->andWhere('d.statut = :statut')
            ->setParameter('today', new \DateTime())
            ->setParameter('statut', 'en_attente')
            ->orderBy('d.dateValidite', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Devis d'un client
     */
    public function findByClient(int $clientId): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.client = :clientId')
            ->setParameter('clientId', $clientId)
            ->orderBy('d.dateEmission', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Devis récents
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('d.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Devis à relancer (expiration proche)
     */
    public function findARelancer(int $days = 7): array
    {
        $date = new \DateTime();
        $date->add(new \DateInterval('P'.$days.'D'));

        return $this->createQueryBuilder('d')
            ->andWhere('d.dateValidite <= :date')
            ->andWhere('d.dateValidite >= :today')
            ->andWhere('d.statut = :statut')
            ->setParameter('date', $date)
            ->setParameter('today', new \DateTime())
            ->setParameter('statut', 'en_attente')
            ->orderBy('d.dateValidite', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques des devis
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('d');

        $statutStats = $this->createQueryBuilder('d')
            ->select('d.statut, COUNT(d.id) as count')
            ->groupBy('d.statut')
            ->getQuery()
            ->getResult();

        // Montant total des devis
        $montantTotal = $this->createQueryBuilder('d')
            ->select('SUM(CAST(d.montantTtc AS DECIMAL(10,2)))')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Montant des devis acceptés
        $montantAccepte = $this->createQueryBuilder('d')
            ->select('SUM(CAST(d.montantTtc AS DECIMAL(10,2)))')
            ->andWhere('d.statut = :statut')
            ->setParameter('statut', 'accepte')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Taux de conversion
        $totalDevis = $qb->select('COUNT(d.id)')->getQuery()->getSingleScalarResult();
        $devisAcceptes = $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.statut = :statut')
            ->setParameter('statut', 'accepte')
            ->getQuery()
            ->getSingleScalarResult();

        $tauxConversion = $totalDevis > 0 ? round(($devisAcceptes / $totalDevis) * 100, 1) : 0;

        return [
            'total' => $totalDevis,
            'en_attente' => $this->createQueryBuilder('d')
                ->select('COUNT(d.id)')
                ->andWhere('d.statut = :statut')
                ->setParameter('statut', 'en_attente')
                ->getQuery()
                ->getSingleScalarResult(),
            'acceptes' => $devisAcceptes,
            'expires' => count($this->findExpires()),
            'a_relancer' => count($this->findARelancer()),
            'statuts' => $statutStats,
            'montant_total' => (float) $montantTotal,
            'montant_accepte' => (float) $montantAccepte,
            'taux_conversion' => $tauxConversion
        ];
    }

    /**
     * Devis par mois
     */
    public function getDevisByMonth(int $year = null): array
    {
        $year = $year ?? (int) date('Y');

        return $this->createQueryBuilder('d')
            ->select('MONTH(d.dateEmission) as mois, COUNT(d.id) as count, SUM(CAST(d.montantTtc AS DECIMAL(10,2))) as montant')
            ->andWhere('YEAR(d.dateEmission) = :year')
            ->setParameter('year', $year)
            ->groupBy('mois')
            ->orderBy('mois', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Top des devis par montant
     */
    public function findTopDevis(int $limit = 10): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('CAST(d.montantTtc AS DECIMAL(10,2))', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}