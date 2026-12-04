<?php

declare(strict_types=1);

namespace App\AccessControl\Infrastructure\Persistence;

use App\AccessControl\Domain\Entity\Role;
use App\Shared\Application\PaginatedResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Role>
 */
class RoleRepository extends ServiceEntityRepository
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
        $page = max(1, $page);
        $perPage = max(1, $perPage);

        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.permissions', 'p')
            ->addSelect('p')
            ->orderBy('r.label', 'ASC');

        if (null !== $q && '' !== trim($q)) {
            $qb->andWhere('LOWER(r.name) LIKE :q OR LOWER(r.label) LIKE :q')
                ->setParameter('q', '%'.strtolower(trim($q)).'%');
        }

        $countQb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)');

        if (null !== $q && '' !== trim($q)) {
            $countQb->andWhere('LOWER(r.name) LIKE :q OR LOWER(r.label) LIKE :q')
                ->setParameter('q', '%'.strtolower(trim($q)).'%');
        }

        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        /** @var list<Role> $items */
        $items = $qb
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->getQuery()
            ->getResult();

        return new PaginatedResult($items, $total, $page, $perPage);
    }

    public function findOneByName(string $name): ?Role
    {
        return $this->findOneBy(['name' => $name]);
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
