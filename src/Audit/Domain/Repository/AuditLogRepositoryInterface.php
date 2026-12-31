<?php

declare(strict_types=1);

namespace App\Audit\Domain\Repository;

interface AuditLogRepositoryInterface
{
    public function deleteOlderThan(\DateTimeImmutable $limit): int;
}
