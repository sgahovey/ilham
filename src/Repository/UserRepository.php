<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Recherche les utilisateurs actifs
     */
    public function findActiveUsers(): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('u.firstName', 'ASC')
            ->addOrderBy('u.lastName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche les collaborateurs (utilisateurs avec un profil collaborateur)
     */
    public function findCollaborateurs(): array
    {
        return $this->createQueryBuilder('u')
            ->join('u.collaborateur', 'c')
            ->andWhere('u.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('c.prenom', 'ASC')
            ->addOrderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche par rôle
     */
    public function findByRole(string $role): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')
            ->andWhere('u.isActive = :active')
            ->setParameter('role', '%"'.$role.'"%')
            ->setParameter('active', true)
            ->orderBy('u.firstName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche par nom/prénom
     */
    public function findBySearch(string $search): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.firstName LIKE :search OR u.lastName LIKE :search OR u.email LIKE :search')
            ->setParameter('search', '%'.$search.'%')
            ->orderBy('u.firstName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques des utilisateurs
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('u');
        
        return [
            'total' => $qb->select('COUNT(u.id)')->getQuery()->getSingleScalarResult(),
            'active' => $qb->select('COUNT(u.id)')
                ->andWhere('u.isActive = true')
                ->getQuery()
                ->getSingleScalarResult(),
            'admins' => $qb->select('COUNT(u.id)')
                ->andWhere('u.roles LIKE :role')
                ->setParameter('role', '%"ROLE_ADMIN"%')
                ->getQuery()
                ->getSingleScalarResult(),
            'collaborateurs' => $qb->select('COUNT(u.id)')
                ->join('u.collaborateur', 'c')
                ->getQuery()
                ->getSingleScalarResult()
        ];
    }
}