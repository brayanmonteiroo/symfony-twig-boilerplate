<?php

declare(strict_types=1);

namespace App\Realtime\Application\MessageHandler;

use App\Realtime\Application\Message\DeliverRealtimeEventMessage;
use App\Realtime\Application\Message\RelayRealtimeOutboxMessage;
use App\Realtime\Domain\Repository\OutboxRepositoryInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DeduplicateStamp;

#[AsMessageHandler]
final readonly class RelayRealtimeOutboxHandler
{
    public function __construct(
        private OutboxRepositoryInterface $outbox,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RelayRealtimeOutboxMessage $message): int
    {
        $now = $this->clock->now();
        $this->outbox->purge($now->modify('-1 day'));

        $ids = $this->outbox->findPendingIds($now->modify('-1 minute'), 500);
        foreach ($ids as $id) {
            $this->bus->dispatch(new DeliverRealtimeEventMessage($id), [new DeduplicateStamp('realtime.relay.'.$id)]);
        }

        return \count($ids);
    }
}
