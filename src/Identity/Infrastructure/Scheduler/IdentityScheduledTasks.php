<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Scheduler;

use App\Identity\Application\Message\CleanupResetPasswordRequestMessage;
use App\Shared\Application\Scheduler\ScheduledTasksProviderInterface;
use Symfony\Component\Scheduler\RecurringMessage;

final readonly class IdentityScheduledTasks implements ScheduledTasksProviderInterface
{
    public function tasks(): array
    {
        return [
            RecurringMessage::cron('0 3 * * *', new CleanupResetPasswordRequestMessage()),
        ];
    }
}
