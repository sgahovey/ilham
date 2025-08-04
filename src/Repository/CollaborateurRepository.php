<?php

namespace App\Repository;

use App\Entity\Collaborateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Collaborateur>
 */
class CollaborateurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Collaborateur::class);
    }

    /**
     * Recherche par statut dans l'entreprise
     */
    public function findByStatut(string $statut): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.statutEntreprise = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('c.prenom', 'ASC')
            ->addOrderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche par rôle dans ILHAM
     */
    public function findByRole(string $role): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.roleIlham LIKE :role')
            ->setParameter('role', '%'.$role.'%')
            ->orderBy('c.prenom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche par nom/prénom
     */
    public function findBySearch(string $search): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.nom LIKE :search OR c.prenom LIKE :search OR c.emailPersonnel LIKE :search')
            ->setParameter('search', '%'.$search.'%')
            ->orderBy('c.prenom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Collaborateurs disponibles (avec disponibilités renseignées)
     */
    public function findAvailable(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.disponibilites IS NOT NULL')
            ->andWhere('c.disponibilites != :empty')
            ->setParameter('empty', '')
            ->orderBy('c.prenom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Collaborateurs avec projets en cours
     */
    public function findWithActiveProjects(): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.projets', 'p')
            ->andWhere('p.statut IN (:statuts)')
            ->setParameter('statuts', ['en_cours', 'attente_validation'])
            ->orderBy('c.prenom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques des collaborateurs
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('c');
        
        $statutStats = $this->createQueryBuilder('c')
            ->select('c.statutEntreprise, COUNT(c.id) as count')
            ->groupBy('c.statutEntreprise')
            ->getQuery()
            ->getResult();

        $roleStats = $this->createQueryBuilder('c')
            ->select('c.roleIlham, COUNT(c.id) as count')
            ->groupBy('c.roleIlham')
            ->getQuery()
            ->getResult();

        return [
            'total' => $qb->select('COUNT(c.id)')->getQuery()->getSingleScalarResult(),
            'with_user_account' => $qb->select('COUNT(c.id)')
                ->join('c.user', 'u')
                ->getQuery()
                ->getSingleScalarResult(),
            'statuts' => $statutStats,
            'roles' => $roleStats
        ];
    }

    /**
     * Collaborateurs récemment ajoutés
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
     * Collaborateurs par type de collaboration
     */
    public function findByTypeCollaboration(string $type): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.typeCollaboration = :type')
            ->setParameter('type', $type)
            ->orderBy('c.prenom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}