<?php

namespace App\Repository;

use App\Entity\Facture;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Facture>
 */
class FactureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Facture::class);
    }

    /**
     * Factures par statut
     */
    public function findByStatut(string $statut): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('f.dateEmission', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Factures en attente de paiement
     */
    public function findEnAttentePaiement(): array
    {
        return $this->findByStatut('en_attente');
    }

    /**
     * Factures payées
     */
    public function findPayees(): array
    {
        return $this->findByStatut('payee');
    }

    /**
     * Factures en retard
     */
    public function findEnRetard(): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.dateEcheance < :today')
            ->andWhere('f.statut NOT IN (:statuts_payees)')
            ->setParameter('today', new \DateTime())
            ->setParameter('statuts_payees', ['payee', 'annulee'])
            ->orderBy('f.dateEcheance', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Factures d'un client
     */
    public function findByClient(int $clientId): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.client = :clientId')
            ->setParameter('clientId', $clientId)
            ->orderBy('f.dateEmission', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Factures récentes
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('f')
            ->orderBy('f.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Factures à échéance proche
     */
    public function findEcheanceProche(int $days = 7): array
    {
        $date = new \DateTime();
        $date->add(new \DateInterval('P'.$days.'D'));

        return $this->createQueryBuilder('f')
            ->andWhere('f.dateEcheance <= :date')
            ->andWhere('f.dateEcheance >= :today')
            ->andWhere('f.statut NOT IN (:statuts_payees)')
            ->setParameter('date', $date)
            ->setParameter('today', new \DateTime())
            ->setParameter('statuts_payees', ['payee', 'annulee'])
            ->orderBy('f.dateEcheance', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Chiffre d'affaires par période
     */
    public function getChiffreAffairesPeriode(\DateTime $dateDebut, \DateTime $dateFin): array
    {
        return $this->createQueryBuilder('f')
            ->select('SUM(CAST(f.montantTtc AS DECIMAL(10,2))) as total, SUM(CAST(f.montantPaye AS DECIMAL(10,2))) as paye')
            ->andWhere('f.dateEmission BETWEEN :debut AND :fin')
            ->setParameter('debut', $dateDebut)
            ->setParameter('fin', $dateFin)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Statistiques des factures
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('f');

        $statutStats = $this->createQueryBuilder('f')
            ->select('f.statut, COUNT(f.id) as count')
            ->groupBy('f.statut')
            ->getQuery()
            ->getResult();

        // Montant total facturé
        $montantTotal = $this->createQueryBuilder('f')
            ->select('SUM(CAST(f.montantTtc AS DECIMAL(10,2)))')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Montant payé
        $montantPaye = $this->createQueryBuilder('f')
            ->select('SUM(CAST(f.montantPaye AS DECIMAL(10,2)))')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Montant en attente
        $montantEnAttente = $this->createQueryBuilder('f')
            ->select('SUM(CAST(f.montantRestant AS DECIMAL(10,2)))')
            ->andWhere('f.statut IN (:statuts)')
            ->setParameter('statuts', ['en_attente', 'partiellement_payee', 'en_retard'])
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        return [
            'total' => $qb->select('COUNT(f.id)')->getQuery()->getSingleScalarResult(),
            'en_attente' => $this->createQueryBuilder('f')
                ->select('COUNT(f.id)')
                ->andWhere('f.statut = :statut')
                ->setParameter('statut', 'en_attente')
                ->getQuery()
                ->getSingleScalarResult(),
            'payees' => $this->createQueryBuilder('f')
                ->select('COUNT(f.id)')
                ->andWhere('f.statut = :statut')
                ->setParameter('statut', 'payee')
                ->getQuery()
                ->getSingleScalarResult(),
            'en_retard' => count($this->findEnRetard()),
            'echeance_proche' => count($this->findEcheanceProche()),
            'statuts' => $statutStats,
            'montant_total' => (float) $montantTotal,
            'montant_paye' => (float) $montantPaye,
            'montant_en_attente' => (float) $montantEnAttente,
            'taux_recouvrement' => $montantTotal > 0 ? round(($montantPaye / $montantTotal) * 100, 1) : 0
        ];
    }

    /**
     * Chiffre d'affaires par mois
     */
    public function getChiffreAffairesByMonth(int $year = null): array
    {
        $year = $year ?? (int) date('Y');

        return $this->createQueryBuilder('f')
            ->select('MONTH(f.dateEmission) as mois, SUM(CAST(f.montantTtc AS DECIMAL(10,2))) as montant_facture, SUM(CAST(f.montantPaye AS DECIMAL(10,2))) as montant_paye')
            ->andWhere('YEAR(f.dateEmission) = :year')
            ->setParameter('year', $year)
            ->groupBy('mois')
            ->orderBy('mois', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Factures les plus importantes
     */
    public function findTopFactures(int $limit = 10): array
    {
        return $this->createQueryBuilder('f')
            ->orderBy('CAST(f.montantTtc AS DECIMAL(10,2))', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Factures impayées depuis X jours
     */
    public function findImpayeesDepuis(int $days): array
    {
        $date = new \DateTime();
        $date->sub(new \DateInterval('P'.$days.'D'));

        return $this->createQueryBuilder('f')
            ->andWhere('f.dateEcheance < :date')
            ->andWhere('f.statut NOT IN (:statuts_payees)')
            ->setParameter('date', $date)
            ->setParameter('statuts_payees', ['payee', 'annulee'])
            ->orderBy('f.dateEcheance', 'ASC')
            ->getQuery()
            ->getResult();
    }
}