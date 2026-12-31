<?php

declare(strict_types=1);

namespace App\AccessControl\Infrastructure\Persistence;

use App\AccessControl\Application\Dto\RoleListItem;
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
     * @return PaginatedResult<RoleListItem>
     */
    public function searchPaginated(?string $q, int $page, int $perPage = 15): PaginatedResult
    {
        $qb = $this->createQueryBuilder('r')
            ->orderBy('r.label', 'ASC')
            ->addOrderBy('r.id', 'ASC');

        if (null !== $q && '' !== trim($q)) {
            $qb->andWhere('LOWER(r.name) LIKE :q OR LOWER(r.label) LIKE :q')
                ->setParameter('q', '%'.strtolower(trim($q)).'%');
        }

        $result = QueryPaginator::fromQueryBuilder($qb, Role::class, $page, $perPage);
        if ([] === $result->items) {
            return new PaginatedResult([], $result->total, $result->page, $result->perPage);
        }

        /** @var list<array{id: int, total: int|string}> $rows */
        $rows = $this->createQueryBuilder('r')
            ->select('r.id AS id, COUNT(p.id) AS total')
            ->leftJoin('r.permissions', 'p')
            ->andWhere('r.id IN (:ids)')
            ->setParameter('ids', array_map(static fn (Role $role): int => (int) $role->getId(), $result->items))
            ->groupBy('r.id')
            ->getQuery()
            ->getArrayResult();
        $counts = array_column($rows, 'total', 'id');

        $items = array_map(static fn (Role $role): RoleListItem => new RoleListItem(
            (int) $role->getId(),
            $role->getName(),
            $role->getLabel(),
            (int) ($counts[(int) $role->getId()] ?? 0),
        ), $result->items);

        return new PaginatedResult($items, $result->total, $result->page, $result->perPage);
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
        if ([] === $ids) {
            return [];
        }

        return $this->createQueryBuilder('r')
            ->leftJoin('r.permissions', 'p')
            ->addSelect('p')
            ->andWhere('r.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['label' => 'ASC']);
    }

    public function findAllWithPermissions(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.permissions', 'p')
            ->addSelect('p')
            ->orderBy('r.label', 'ASC')
            ->getQuery()
            ->getResult();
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

    public function findUserIds(Role $role): array
    {
        return array_map(intval(...), $this->getEntityManager()->getConnection()->fetchFirstColumn('SELECT user_id FROM user_roles WHERE role_id = ?', [$role->getId()]));
    }
}
