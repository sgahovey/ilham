<?php

namespace App\Repository;

use App\Entity\Projet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Projet>
 */
class ProjetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Projet::class);
    }

    /**
     * Projets par statut
     */
    public function findByStatut(string $statut): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Projets en cours
     */
    public function findEnCours(): array
    {
        return $this->findByStatut('en_cours');
    }

    /**
     * Projets en retard
     */
    public function findEnRetard(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.dateFinPrevue < :today')
            ->andWhere('p.statut NOT IN (:statuts_termines)')
            ->setParameter('today', new \DateTime())
            ->setParameter('statuts_termines', ['termine', 'annule'])
            ->orderBy('p.dateFinPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Projets assignés à un utilisateur
     */
    public function findByAssignedUser(int $userId): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.assignedTo = :userId OR p.collaborateur = :collabId')
            ->setParameter('userId', $userId)
            ->setParameter('collabId', $userId)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Projets d'un client
     */
    public function findByClient(int $clientId): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.client = :clientId')
            ->setParameter('clientId', $clientId)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche de projets
     */
    public function findBySearch(string $search): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.client', 'c')
            ->andWhere('p.nom LIKE :search OR p.description LIKE :search OR c.nomEntreprise LIKE :search')
            ->setParameter('search', '%'.$search.'%')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Projets récents
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Projets à livrer bientôt
     */
    public function findDueSoon(int $days = 7): array
    {
        $date = new \DateTime();
        $date->add(new \DateInterval('P'.$days.'D'));

        return $this->createQueryBuilder('p')
            ->andWhere('p.dateFinPrevue <= :date')
            ->andWhere('p.dateFinPrevue >= :today')
            ->andWhere('p.statut NOT IN (:statuts_termines)')
            ->setParameter('date', $date)
            ->setParameter('today', new \DateTime())
            ->setParameter('statuts_termines', ['termine', 'annule'])
            ->orderBy('p.dateFinPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques des projets
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('p');

        $statutStats = $this->createQueryBuilder('p')
            ->select('p.statut, COUNT(p.id) as count')
            ->groupBy('p.statut')
            ->getQuery()
            ->getResult();

        // Budget total des projets
        $budgetTotal = $this->createQueryBuilder('p')
            ->select('SUM(CAST(p.budget AS DECIMAL(10,2)))')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Budget des projets en cours
        $budgetEnCours = $this->createQueryBuilder('p')
            ->select('SUM(CAST(p.budget AS DECIMAL(10,2)))')
            ->andWhere('p.statut = :statut')
            ->setParameter('statut', 'en_cours')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Progression moyenne
        $progressionMoyenne = $this->createQueryBuilder('p')
            ->select('AVG(p.progression)')
            ->andWhere('p.statut = :statut')
            ->setParameter('statut', 'en_cours')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        return [
            'total' => $qb->select('COUNT(p.id)')->getQuery()->getSingleScalarResult(),
            'en_cours' => $this->createQueryBuilder('p')
                ->select('COUNT(p.id)')
                ->andWhere('p.statut = :statut')
                ->setParameter('statut', 'en_cours')
                ->getQuery()
                ->getSingleScalarResult(),
            'en_retard' => count($this->findEnRetard()),
            'a_livrer_bientot' => count($this->findDueSoon()),
            'statuts' => $statutStats,
            'budget_total' => (float) $budgetTotal,
            'budget_en_cours' => (float) $budgetEnCours,
            'progression_moyenne' => round((float) $progressionMoyenne, 1)
        ];
    }

    /**
     * Projets par mois (pour les graphiques)
     */
    public function getProjectsByMonth(int $year = null): array
    {
        $year = $year ?? (int) date('Y');

        return $this->createQueryBuilder('p')
            ->select('MONTH(p.createdAt) as mois, COUNT(p.id) as count')
            ->andWhere('YEAR(p.createdAt) = :year')
            ->setParameter('year', $year)
            ->groupBy('mois')
            ->orderBy('mois', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Projets les plus rentables
     */
    public function findMostProfitable(int $limit = 10): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.budget IS NOT NULL')
            ->orderBy('CAST(p.budget AS DECIMAL(10,2))', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}