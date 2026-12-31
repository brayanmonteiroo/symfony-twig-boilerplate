<?php

declare(strict_types=1);

namespace App\Realtime\Infrastructure\Scheduler;

use App\Realtime\Application\Message\RelayRealtimeOutboxMessage;
use App\Shared\Application\Scheduler\ScheduledTasksProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\RecurringMessage;

final readonly class RealtimeScheduledTasks implements ScheduledTasksProviderInterface
{
    public function __construct(
        #[Autowire(param: 'app.realtime.enabled')]
        private bool $enabled,
    ) {
    }

    public function tasks(): array
    {
        return $this->enabled ? [RecurringMessage::cron('* * * * *', new RelayRealtimeOutboxMessage())] : [];
    }
}
