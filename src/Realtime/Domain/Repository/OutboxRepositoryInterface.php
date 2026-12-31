<?php

declare(strict_types=1);

namespace App\Realtime\Domain\Repository;

use App\Realtime\Domain\Entity\OutboxEvent;

interface OutboxRepositoryInterface
{
    public function save(OutboxEvent $event): void;

    public function findById(string $id): ?OutboxEvent;

    /**
     * @return list<string>
     */
    public function findPendingIds(\DateTimeImmutable $createdBefore, int $limit): array;

    public function countPending(\DateTimeImmutable $createdBefore): int;

    public function purge(\DateTimeImmutable $before): int;
}
