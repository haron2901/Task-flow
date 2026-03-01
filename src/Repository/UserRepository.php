<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository for User entity.
 *
 * Provides common user-related database operations:
 * - Finding users by email or refresh token
 * - Checking existence
 * - Saving entities
 *
 * Extends Doctrine ServiceEntityRepository for standard ORM operations.
 */
class UserRepository extends ServiceEntityRepository
{
    /**
     * Constructor.
     *
     * @param ManagerRegistry $registry Doctrine service registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Checks if a user exists by email.
     *
     * @param string $email Email to check
     * @return bool True if user exists, false otherwise
     */
    public function existsByEmail(string $email): bool
    {
        return (bool) $this->findOneBy(['email' => $email]);
    }

    /**
     * Persists and optionally flushes a User entity.
     *
     * @param User $entity The user entity to persist
     * @param bool $flush  Whether to flush immediately (default: true)
     */
    public function save(User $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Finds a user by their hashed refresh token.
     *
     * @param string $hashedToken The SHA-256 hashed refresh token
     * @return User|null Returns the user if found, null otherwise
     */
    public function findOneByRefreshToken(string $hashedToken): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.refreshToken = :token')
            ->setParameter('token', $hashedToken)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Finds a user by email.
     *
     * @param string $email User's email
     * @return User|null Returns the user if found, null otherwise
     */
    public function findOneByEmail(string $email): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.email = :email')
            ->setParameter('email', $email)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
