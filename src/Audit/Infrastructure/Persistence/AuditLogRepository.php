<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Persistence;

use App\Audit\Domain\Entity\AuditLog;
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
    public function search(?string $q = null, ?string $action = null, int $limit = 100): array
    {
        $qb = $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit);

        if (null !== $q && '' !== trim($q)) {
            $qb->andWhere('LOWER(a.actorEmail) LIKE :q OR LOWER(a.entityType) LIKE :q OR a.entityId LIKE :q')
                ->setParameter('q', '%'.strtolower(trim($q)).'%');
        }

        if (null !== $action && '' !== trim($action)) {
            $qb->andWhere('a.action = :action')
                ->setParameter('action', $action);
        }

        return $qb->getQuery()->getResult();
    }

    public function save(AuditLog $auditLog, bool $flush = true): void
    {
        $this->getEntityManager()->persist($auditLog);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
