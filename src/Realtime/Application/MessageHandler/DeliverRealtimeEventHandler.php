<?php

declare(strict_types=1);

namespace App\Realtime\Application\MessageHandler;

use App\Realtime\Application\Message\DeliverRealtimeEventMessage;
use App\Realtime\Application\RealtimeTransportInterface;
use App\Realtime\Domain\Repository\OutboxRepositoryInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeliverRealtimeEventHandler
{
    public function __construct(
        private OutboxRepositoryInterface $outbox,
        private RealtimeTransportInterface $transport,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(DeliverRealtimeEventMessage $message): void
    {
        $event = $this->outbox->findById($message->eventId);
        if (null === $event || $event->isDelivered()) {
            return;
        }

        try {
            $this->transport->send($event->getId(), $event->getTopics(), $event->getPayload());
        } catch (\Throwable $e) {
            $event->markFailed();
            $this->outbox->save($event);

            throw $e;
        }

        $event->markDelivered($this->clock->now());
        $this->outbox->save($event);
    }
}
