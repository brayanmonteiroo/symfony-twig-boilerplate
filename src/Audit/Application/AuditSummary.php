<?php

declare(strict_types=1);

namespace App\Audit\Application;

use App\Audit\Domain\Entity\AuditLog;
use App\Audit\Infrastructure\Persistence\AuditLogRepository;

final readonly class AuditSummary
{
    public function __construct(
        private AuditLogRepository $logs,
    ) {
    }

    public function countLogs(): int
    {
        return $this->logs->count([]);
    }

    /**
     * @return list<AuditLog>
     */
    public function recent(int $limit = 5): array
    {
        return $this->logs->search(limit: $limit);
    }
}
