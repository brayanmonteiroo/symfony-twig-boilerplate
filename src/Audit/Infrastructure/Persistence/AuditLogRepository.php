<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Persistence;

use App\Audit\Domain\Entity\AuditLog;
use App\Shared\Application\PaginatedResult;
use App\Shared\Infrastructure\Persistence\QueryPaginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository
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
    public function searchPaginated(?string $q, ?string $action, int $page, int $perPage = 15): PaginatedResult
    {
        $qb = $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');

        $pattern = QueryPaginator::contains($q);
        if (null !== $pattern) {
            $qb->andWhere('LOWER(a.actorEmail) LIKE :q ESCAPE \'!\' OR LOWER(a.entityType) LIKE :q ESCAPE \'!\' OR LOWER(a.entityId) LIKE :q ESCAPE \'!\'')
                ->setParameter('q', $pattern);
        }

        if (null !== $action && '' !== trim($action)) {
            $qb->andWhere('a.action = :action')
                ->setParameter('action', $action);
        }

        return QueryPaginator::fromQueryBuilder($qb, AuditLog::class, $page, $perPage, fetchJoinCollection: false);
    }

    public function save(AuditLog $auditLog, bool $flush = true): void
    {
        $this->getEntityManager()->persist($auditLog);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
