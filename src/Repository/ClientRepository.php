<?php

namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Client>
 */
class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    /**
     * Recherche par statut
     */
    public function findByStatut(string $statut): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('c.nomEntreprise', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche par secteur d'activité
     */
    public function findBySecteur(string $secteur): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.secteurActivite LIKE :secteur')
            ->setParameter('secteur', '%'.$secteur.'%')
            ->orderBy('c.nomEntreprise', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche générale
     */
    public function findBySearch(string $search): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.nomEntreprise LIKE :search OR c.nomContact LIKE :search OR c.prenomContact LIKE :search OR c.email LIKE :search')
            ->setParameter('search', '%'.$search.'%')
            ->orderBy('c.nomEntreprise', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Clients actifs (avec projets en cours)
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.projets', 'p')
            ->andWhere('p.statut IN (:statuts)')
            ->setParameter('statuts', ['en_cours', 'attente_validation'])
            ->groupBy('c.id')
            ->orderBy('c.nomEntreprise', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Prospects (statut prospect)
     */
    public function findProspects(): array
    {
        return $this->findByStatut('prospect');
    }

    /**
     * Clients récents
     */
    public function findRecent(int $limit = 5): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Clients les plus rentables
     */
    public function findTopClients(int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.projets', 'p')
            ->select('c, SUM(CAST(p.budget AS DECIMAL(10,2))) as totalBudget')
            ->groupBy('c.id')
            ->orderBy('totalBudget', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques des clients
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('c');
        
        $statutStats = $this->createQueryBuilder('c')
            ->select('c.statut, COUNT(c.id) as count')
            ->groupBy('c.statut')
            ->getQuery()
            ->getResult();

        $secteurStats = $this->createQueryBuilder('c')
            ->select('c.secteurActivite, COUNT(c.id) as count')
            ->andWhere('c.secteurActivite IS NOT NULL')
            ->groupBy('c.secteurActivite')
            ->orderBy('count', 'DESC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        // Calcul du chiffre d'affaires total
        $caTotal = $this->createQueryBuilder('c')
            ->leftJoin('c.projets', 'p')
            ->select('SUM(CAST(p.budget AS DECIMAL(10,2)))')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        return [
            'total' => $qb->select('COUNT(c.id)')->getQuery()->getSingleScalarResult(),
            'prospects' => $this->createQueryBuilder('c')
                ->select('COUNT(c.id)')
                ->andWhere('c.statut = :statut')
                ->setParameter('statut', 'prospect')
                ->getQuery()
                ->getSingleScalarResult(),
            'clients_actifs' => $this->createQueryBuilder('c')
                ->select('COUNT(DISTINCT c.id)')
                ->join('c.projets', 'p')
                ->andWhere('p.statut IN (:statuts)')
                ->setParameter('statuts', ['en_cours', 'attente_validation'])
                ->getQuery()
                ->getSingleScalarResult(),
            'statuts' => $statutStats,
            'secteurs' => $secteurStats,
            'chiffre_affaires_total' => (float) $caTotal
        ];
    }

    /**
     * Clients sans projet depuis X jours
     */
    public function findInactive(int $days = 90): array
    {
        $date = new \DateTime();
        $date->sub(new \DateInterval('P'.$days.'D'));

        return $this->createQueryBuilder('c')
            ->leftJoin('c.projets', 'p')
            ->andWhere('p.createdAt IS NULL OR p.createdAt < :date')
            ->setParameter('date', $date)
            ->groupBy('c.id')
            ->orderBy('c.nomEntreprise', 'ASC')
            ->getQuery()
            ->getResult();
    }
}