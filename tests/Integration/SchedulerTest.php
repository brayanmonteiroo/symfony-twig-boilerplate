<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Audit\Application\Message\PurgeAuditLogsMessage;
use App\Identity\Application\Message\CleanupResetPasswordRequestMessage;
use App\Shared\Application\Message\PurgeMessengerHistoryMessage;
use App\Shared\Infrastructure\Scheduler\ScheduleProvider;
use App\Tests\Support\AppTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Messenger\Message\RedispatchMessage;
use Symfony\Component\Scheduler\Generator\MessageGenerator;
use Symfony\Component\Scheduler\Messenger\SchedulerTransport;

final class SchedulerTest extends AppTestCase
{
    public function testScheduledTasksAreForwardedToAsync(): void
    {
        $clock = new MockClock('2026-01-10 00:00:00');
        $generator = new MessageGenerator($this->service(ScheduleProvider::class), 'test', $clock);
        self::assertSame([], iterator_to_array($generator->getMessages(), false));

        $clock->sleep(4 * 3600);
        $this->consume(new SchedulerTransport($generator), name: 'scheduler_default');

        self::assertCount(1, $this->dispatched(CleanupResetPasswordRequestMessage::class));
        self::assertCount(1, $this->dispatched(PurgeAuditLogsMessage::class));
        self::assertCount(1, $this->dispatched(PurgeMessengerHistoryMessage::class));
    }

    public function testOnlyOneSchedulerRunsAtATime(): void
    {
        $provider = $this->service(ScheduleProvider::class);
        $clock = new MockClock('2026-01-10 00:00:00');
        $first = new MessageGenerator($provider, 'test', $clock);
        $second = new MessageGenerator($provider, 'test', $clock);

        iterator_to_array($first->getMessages(), false);
        iterator_to_array($second->getMessages(), false);
        $clock->sleep(4 * 3600);

        self::assertSame([], iterator_to_array($second->getMessages(), false));
        $messages = iterator_to_array($first->getMessages(), false);
        self::assertCount(4, $messages);
        self::assertContainsOnlyInstancesOf(RedispatchMessage::class, $messages);

        $first->getSchedule()->getLock()?->release();
        self::assertSame([], iterator_to_array($second->getMessages(), false), 'O segundo scheduler retoma do checkpoint.');
    }
}
