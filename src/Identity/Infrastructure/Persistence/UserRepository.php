<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\PaginatedResult;
use App\Shared\Infrastructure\Persistence\QueryPaginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface, UserLoaderInterface, UserRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function loadUserByIdentifier(string $identifier): ?UserInterface
    {
        return $this->findOneByEmail($identifier);
    }

    public function findById(int $id): ?User
    {
        return $this->find($id);
    }

    public function findOneByEmail(string $email): ?User
    {
        $identifier = $email;
        /** @var User|null $user */
        $user = $this->createQueryBuilder('u')
            ->leftJoin('u.roles', 'r')
            ->addSelect('r')
            ->leftJoin('r.permissions', 'p')
            ->addSelect('p')
            ->andWhere('LOWER(u.email) = :email')
            ->setParameter('email', strtolower(trim($identifier)))
            ->getQuery()
            ->getOneOrNullResult();

        return $user;
    }

    public function findOneWithRelations(int $id): ?User
    {
        /** @var User|null $user */
        $user = $this->createQueryBuilder('u')
            ->leftJoin('u.roles', 'r')
            ->addSelect('r')
            ->andWhere('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $user;
    }

    /**
     * @return list<User>
     */
    public function search(?string $q = null, ?bool $active = null): array
    {
        return $this->searchPaginated($q, $active, 1, 10_000)->items;
    }

    /**
     * @return PaginatedResult<User>
     */
    public function searchPaginated(?string $q, ?bool $active, int $page, int $perPage = 15): PaginatedResult
    {
        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.roles', 'r')
            ->addSelect('r')
            ->orderBy('u.name', 'ASC')
            ->addOrderBy('u.id', 'ASC');

        if (null !== $q && '' !== trim($q)) {
            $qb->andWhere('LOWER(u.email) LIKE :q OR LOWER(u.name) LIKE :q')
                ->setParameter('q', '%'.strtolower(trim($q)).'%');
        }

        if (null !== $active) {
            $qb->andWhere('u.isActive = :active')
                ->setParameter('active', $active);
        }

        return QueryPaginator::fromQueryBuilder($qb, User::class, $page, $perPage, fetchJoinCollection: true);
    }

    public function save(User $user, bool $flush = true): void
    {
        $this->getEntityManager()->persist($user);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(User $user, bool $flush = true): void
    {
        $this->getEntityManager()->remove($user);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
