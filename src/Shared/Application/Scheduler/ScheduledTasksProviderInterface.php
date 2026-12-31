<?php

declare(strict_types=1);

namespace App\Shared\Application\Scheduler;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Scheduler\RecurringMessage;

/**
 * Cada módulo implementa esta interface para registrar seus agendamentos.
 * As mensagens são executadas no transporte `async`.
 */
#[AutoconfigureTag(self::TAG)]
interface ScheduledTasksProviderInterface
{
    public const string TAG = 'app.scheduled_tasks';

    /**
     * @return list<RecurringMessage>
     */
    public function tasks(): array;
}
