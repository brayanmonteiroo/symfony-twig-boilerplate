<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Application\Message\DeliverRealtimeEventMessage;
use App\Realtime\Domain\Entity\OutboxEvent;
use App\Realtime\Domain\Repository\OutboxRepositoryInterface;
use App\Realtime\Domain\Topic;
use App\Shared\Application\AfterCommit;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class RealtimePublisher implements RealtimePublisherInterface
{
    private const int MAX_BYTES = 131072;

    public function __construct(
        #[Autowire(param: 'app.realtime.enabled')]
        private bool $enabled,
        private OutboxRepositoryInterface $outbox,
        private RealtimeTransportInterface $transport,
        private AfterCommit $afterCommit,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function publish(Topic|array $topics, RealtimeEvent $event): void
    {
        if (!$this->enabled) {
            return;
        }

        $id = bin2hex(random_bytes(16));
        $now = $this->clock->now();
        $this->outbox->save(new OutboxEvent($id, $this->names($topics), $this->encode($id, $topics, $event, $now), $now));

        $this->afterCommit->defer(function () use ($id): void {
            try {
                $this->bus->dispatch(new DeliverRealtimeEventMessage($id));
            } catch (\Throwable $e) {
                // O evento continua no outbox e será reenviado pela rotina agendada.
                $this->logger->warning('Falha ao enfileirar evento de tempo real.', ['id' => $id, 'exception' => $e]);
            }
        });
    }

    public function publishEphemeral(Topic|array $topics, RealtimeEvent $event): void
    {
        if (!$this->enabled) {
            return;
        }

        $id = bin2hex(random_bytes(16));
        $payload = $this->encode($id, $topics, $event, $this->clock->now());
        try {
            $this->transport->send($id, $this->names($topics), $payload);
        } catch (\Throwable $e) {
            $this->logger->warning('Evento efêmero descartado.', ['type' => $event->type, 'exception' => $e]);
        }
    }

    /**
     * @param Topic|list<Topic> $topics
     */
    private function encode(string $id, Topic|array $topics, RealtimeEvent $event, \DateTimeImmutable $at): string
    {
        $payload = json_encode([
            'id' => $id,
            'type' => $event->type,
            'version' => $event->version,
            'occurredAt' => $at->format(\DateTimeInterface::ATOM),
            'topics' => $this->names($topics),
            'data' => (object) $event->data,
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);

        if (\strlen($payload) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Evento de tempo real excede 128 KB.');
        }

        return $payload;
    }

    /**
     * @param Topic|list<Topic> $topics
     *
     * @return list<string>
     */
    private function names(Topic|array $topics): array
    {
        $names = array_values(array_unique(array_map(static fn (Topic $t): string => $t->name, $topics instanceof Topic ? [$topics] : $topics)));
        if ([] === $names) {
            throw new \InvalidArgumentException('Informe ao menos um tópico.');
        }

        return $names;
    }
}
