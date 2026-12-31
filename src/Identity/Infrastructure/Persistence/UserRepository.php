<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence;

use App\AccessControl\Domain\RoleName;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\PaginatedResult;
use App\Shared\Infrastructure\Persistence\QueryPaginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @extends ServiceEntityRepository<User>
 *
 * @implements UserProviderInterface<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface, UserLoaderInterface, UserProviderInterface, UserRepositoryInterface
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

    public function loadUserByIdentifier(string $identifier): User
    {
        return $this->findOneByEmail($identifier) ?? throw new UserNotFoundException('Usuário não encontrado.');
    }

    public function refreshUser(UserInterface $user): User
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $refreshed = null === $user->getId() ? null : $this->findOneWithPermissions($user->getId());
        if (null === $refreshed || !$refreshed->isActive()) {
            throw new UserNotFoundException('Usuário inexistente ou inativo.');
        }

        return $refreshed;
    }

    public function supportsClass(string $class): bool
    {
        return is_a($class, User::class, true);
    }

    public function findById(int $id): ?User
    {
        return $this->find($id);
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->withPermissions()
            ->andWhere('u.email = :email')
            ->setParameter('email', strtolower(trim($email)))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneWithPermissions(int $id): ?User
    {
        return $this->withPermissions()
            ->andWhere('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countOtherActiveAdministrators(User $user): int
    {
        $connection = $this->getEntityManager()->getConnection();
        // Serializa alterações concorrentes sobre administradores.
        $connection->executeQuery('SELECT id FROM roles WHERE name = ? FOR UPDATE', [RoleName::Administrator->value]);

        return (int) $connection->fetchOne(
            'SELECT COUNT(*) FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id WHERE r.name = ? AND u.is_active = TRUE AND u.id <> ?',
            [RoleName::Administrator->value, $user->getId()],
        );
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
     * @return PaginatedResult<User>
     */
    public function searchPaginated(?string $q, ?bool $active, int $page, int $perPage = 15): PaginatedResult
    {
        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.roles', 'r')
            ->addSelect('r')
            ->orderBy('u.name', 'ASC')
            ->addOrderBy('u.id', 'ASC');

        $pattern = QueryPaginator::contains($q);
        if (null !== $pattern) {
            $qb->andWhere('LOWER(u.email) LIKE :q ESCAPE \'!\' OR LOWER(u.name) LIKE :q ESCAPE \'!\'')
                ->setParameter('q', $pattern);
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

    private function withPermissions(): QueryBuilder
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.roles', 'r')
            ->addSelect('r')
            ->leftJoin('r.permissions', 'p')
            ->addSelect('p');
    }
}
