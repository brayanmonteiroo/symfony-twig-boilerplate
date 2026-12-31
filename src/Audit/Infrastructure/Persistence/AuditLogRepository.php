<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Persistence;

use App\Audit\Domain\Entity\AuditLog;
use App\Audit\Domain\Repository\AuditLogRepositoryInterface;
use App\Shared\Application\PaginatedResult;
use App\Shared\Infrastructure\Persistence\ListSort;
use App\Shared\Infrastructure\Persistence\QueryPaginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository implements AuditLogRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLog::class);
    }

    /**
     * @return list<AuditLog>
     */
    public function findRecent(int $limit): array
    {
        return $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return PaginatedResult<AuditLog>
     */
    public function searchPaginated(?string $q, ?string $action, int $page, int $perPage = 15, ?string $sort = null, ?string $direction = null, ?string $actor = null, ?string $entity = null): PaginatedResult
    {
        $listSort = ListSort::resolve($sort, $direction, [
            'createdAt' => 'a.createdAt',
            'action' => 'a.action',
            'entity' => 'a.entityType',
            'actor' => 'a.actorEmail',
        ], 'createdAt', 'DESC');

        $qb = $this->createQueryBuilder('a')
            ->orderBy($listSort->expression, $listSort->direction);
        if ('entity' === $listSort->key) {
            $qb->addOrderBy('a.entityId', $listSort->direction);
        }
        $qb->addOrderBy('a.id', $listSort->direction);

        $pattern = QueryPaginator::contains($q);
        if (null !== $pattern) {
            $qb->andWhere('LOWER(a.actorEmail) LIKE :q ESCAPE \'!\' OR LOWER(a.entityType) LIKE :q ESCAPE \'!\' OR LOWER(a.entityId) LIKE :q ESCAPE \'!\'')
                ->setParameter('q', $pattern);
        }

        if (null !== $action && '' !== trim($action)) {
            $qb->andWhere('a.action = :action')
                ->setParameter('action', $action);
        }

        $actorPattern = QueryPaginator::contains($actor);
        if (null !== $actorPattern) {
            $qb->andWhere('LOWER(a.actorEmail) LIKE :actor ESCAPE \'!\'')
                ->setParameter('actor', $actorPattern);
        }

        if (null !== $entity && '' !== trim($entity)) {
            $qb->andWhere('a.entityType = :entity')
                ->setParameter('entity', $entity);
        }

        return QueryPaginator::fromQueryBuilder($qb, AuditLog::class, $page, $perPage, fetchJoinCollection: false);
    }

    /**
     * @return list<string>
     */
    public function distinctEntityTypes(): array
    {
        /** @var list<string> $types */
        $types = $this->createQueryBuilder('a')
            ->select('DISTINCT a.entityType')
            ->orderBy('a.entityType', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        return $types;
    }

    public function save(AuditLog $auditLog, bool $flush = true): void
    {
        $this->getEntityManager()->persist($auditLog);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function deleteOlderThan(\DateTimeImmutable $limit): int
    {
        $removed = 0;

        do {
            /** @var list<int> $ids */
            $ids = $this->createQueryBuilder('a')
                ->select('a.id')
                ->andWhere('a.createdAt < :limit')
                ->setParameter('limit', $limit)
                ->setMaxResults(500)
                ->getQuery()
                ->getSingleColumnResult();

            if ([] === $ids) {
                break;
            }

            $removed += (int) $this->createQueryBuilder('a')
                ->delete()
                ->andWhere('a.id IN (:ids)')
                ->setParameter('ids', $ids)
                ->getQuery()
                ->execute();
        } while (500 === \count($ids));

        return $removed;
    }
}
