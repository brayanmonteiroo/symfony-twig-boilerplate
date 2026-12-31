<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Scheduler;

use App\Audit\Application\Message\PurgeAuditLogsMessage;
use App\Shared\Application\Scheduler\ScheduledTasksProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\RecurringMessage;

final readonly class AuditScheduledTasks implements ScheduledTasksProviderInterface
{
    public function __construct(
        #[Autowire(param: 'app.audit.retention_days')]
        private int $retentionDays,
    ) {
    }

    public function tasks(): array
    {
        return [
            RecurringMessage::cron('15 3 * * *', new PurgeAuditLogsMessage($this->retentionDays)),
        ];
    }
}
