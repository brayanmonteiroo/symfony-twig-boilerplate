<?php

declare(strict_types=1);

namespace App\Shared\MessageHandler;

use App\Shared\Message\HeartbeatMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class HeartbeatMessageHandler
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(HeartbeatMessage $message): void
    {
        $this->logger->info('Heartbeat recebido.', [
            'source' => $message->source,
            'at' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ]);
    }
}
