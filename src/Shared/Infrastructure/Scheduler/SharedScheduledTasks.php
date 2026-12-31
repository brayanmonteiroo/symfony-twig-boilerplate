<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Scheduler;

use App\Shared\Application\Message\PurgeMessengerHistoryMessage;
use App\Shared\Application\Scheduler\ScheduledTasksProviderInterface;
use Symfony\Component\Scheduler\RecurringMessage;

final readonly class SharedScheduledTasks implements ScheduledTasksProviderInterface
{
    public function tasks(): array
    {
        return [
            RecurringMessage::cron('30 3 * * *', new PurgeMessengerHistoryMessage()),
        ];
    }
}
