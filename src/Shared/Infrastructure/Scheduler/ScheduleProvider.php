<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Scheduler;

use App\Shared\Application\Scheduler\ScheduledTasksProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Message\RedispatchMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Component\Scheduler\Trigger\StaticMessageProvider;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule]
final readonly class ScheduleProvider implements ScheduleProviderInterface
{
    public const string LOCK_RESOURCE = 'scheduler_default';

    /**
     * @param iterable<ScheduledTasksProviderInterface> $providers
     */
    public function __construct(
        #[Autowire(service: 'cache.scheduler')]
        private CacheInterface $cache,
        private LockFactory $lockFactory,
        #[AutowireIterator(ScheduledTasksProviderInterface::TAG)]
        private iterable $providers,
    ) {
    }

    public function getSchedule(): Schedule
    {
        $schedule = (new Schedule())
            ->lock($this->lockFactory->createLock(self::LOCK_RESOURCE))
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true);

        foreach ($this->providers as $provider) {
            foreach ($provider->tasks() as $task) {
                $schedule->add($this->forwardToAsync($task));
            }
        }

        return $schedule;
    }

    /**
     * O scheduler executa no próprio processo as mensagens que recebe;
     * RedispatchMessage encaminha o trabalho para o worker.
     */
    private function forwardToAsync(RecurringMessage $task): RecurringMessage
    {
        $provider = $task->getProvider();
        if (!$provider instanceof StaticMessageProvider) {
            throw new \LogicException('Agendamentos aceitam apenas mensagens estáticas.');
        }

        $now = new \DateTimeImmutable();
        $context = new MessageContext('default', $task->getId(), $task->getTrigger(), $now, null);
        $messages = [];
        foreach ($provider->getMessages($context) as $message) {
            $messages[] = new RedispatchMessage($message, 'async');
        }

        return RecurringMessage::trigger($task->getTrigger(), new StaticMessageProvider($messages, $provider->getId(), (string) $provider));
    }
}
