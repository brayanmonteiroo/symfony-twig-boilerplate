<?php

declare(strict_types=1);

namespace App\AccessControl\Infrastructure\Persistence;

use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\Repository\RoleRepositoryInterface;
use App\Shared\Application\PaginatedResult;
use App\Shared\Infrastructure\Persistence\QueryPaginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Role>
 */
class RoleRepository extends ServiceEntityRepository implements RoleRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Role::class);
    }

    /**
     * @return list<Role>
     */
    public function search(?string $q = null): array
    {
        return $this->searchPaginated($q, 1, 10_000)->items;
    }

    /**
     * @return PaginatedResult<Role>
     */
    public function searchPaginated(?string $q, int $page, int $perPage = 15): PaginatedResult
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.permissions', 'p')
            ->addSelect('p')
            ->orderBy('r.label', 'ASC')
            ->addOrderBy('r.id', 'ASC');

        if (null !== $q && '' !== trim($q)) {
            $qb->andWhere('LOWER(r.name) LIKE :q OR LOWER(r.label) LIKE :q')
                ->setParameter('q', '%'.strtolower(trim($q)).'%');
        }

        return QueryPaginator::fromQueryBuilder($qb, Role::class, $page, $perPage, fetchJoinCollection: true);
    }

    public function findOneWithRelations(int $id): ?Role
    {
        /** @var Role|null $role */
        $role = $this->createQueryBuilder('r')
            ->leftJoin('r.permissions', 'p')
            ->addSelect('p')
            ->andWhere('r.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $role;
    }

    public function findOneByName(string $name): ?Role
    {
        return $this->findOneBy(['name' => $name]);
    }

    public function findByIds(array $ids): array
    {
        return [] === $ids ? [] : $this->findBy(['id' => $ids]);
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['label' => 'ASC']);
    }

    public function hasUsers(Role $role): bool
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(u.id)')
            ->innerJoin('r.users', 'u')
            ->andWhere('r.id = :id')
            ->setParameter('id', $role->getId())
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    public function save(Role $role, bool $flush = true): void
    {
        $this->getEntityManager()->persist($role);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Role $role, bool $flush = true): void
    {
        $this->getEntityManager()->remove($role);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
