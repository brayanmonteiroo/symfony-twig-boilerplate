<?php

declare(strict_types=1);

namespace App\Realtime\Infrastructure\Persistence;

use App\Realtime\Domain\Entity\OutboxEvent;
use App\Realtime\Domain\Repository\OutboxRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OutboxEvent>
 */
class OutboxRepository extends ServiceEntityRepository implements OutboxRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OutboxEvent::class);
    }

    public function save(OutboxEvent $event): void
    {
        $this->getEntityManager()->persist($event);
        $this->getEntityManager()->flush();
    }

    public function findById(string $id): ?OutboxEvent
    {
        return $this->find($id);
    }

    public function findPendingIds(\DateTimeImmutable $createdBefore, int $limit): array
    {
        /** @var list<string> $ids */
        $ids = $this->createQueryBuilder('e')
            ->select('e.id')
            ->andWhere('e.deliveredAt IS NULL AND e.createdAt < :before')
            ->setParameter('before', $createdBefore)
            ->orderBy('e.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getSingleColumnResult();

        return $ids;
    }

    public function countPending(\DateTimeImmutable $createdBefore): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.deliveredAt IS NULL AND e.createdAt < :before')
            ->setParameter('before', $createdBefore)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function purge(\DateTimeImmutable $before): int
    {
        return (int) $this->createQueryBuilder('e')
            ->delete()
            ->andWhere('e.createdAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }
}
