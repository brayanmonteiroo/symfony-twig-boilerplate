<?php

declare(strict_types=1);

namespace App\Shared\Application\MessageHandler;

use App\Shared\Application\Message\PurgeMessengerHistoryMessage;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Zenstruck\Messenger\Monitor\History\Specification;
use Zenstruck\Messenger\Monitor\History\Storage;

#[AsMessageHandler]
final readonly class PurgeMessengerHistoryHandler
{
    public function __construct(
        private Storage $storage,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(PurgeMessengerHistoryMessage $message): int
    {
        if ($message->retentionDays < 1) {
            throw new \InvalidArgumentException('A retenção do histórico deve ser de pelo menos 1 dia.');
        }

        $limit = $this->clock->now()->modify(\sprintf('-%d days', $message->retentionDays));
        $removed = $this->storage->purge(Specification::new()->to($limit));
        $this->logger->info('Histórico antigo do Messenger removido.', ['removed' => $removed]);

        return $removed;
    }
}
