<?php

declare(strict_types=1);

namespace App\Audit\Application\MessageHandler;

use App\Audit\Application\Message\PurgeAuditLogsMessage;
use App\Audit\Domain\Repository\AuditLogRepositoryInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class PurgeAuditLogsHandler
{
    public function __construct(
        private AuditLogRepositoryInterface $auditLogs,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(PurgeAuditLogsMessage $message): int
    {
        if ($message->retentionDays < 1) {
            $this->logger->info('Retenção de auditoria desligada; nenhum registro foi removido.');

            return 0;
        }

        $limit = $this->clock->now()->modify(\sprintf('-%d days', $message->retentionDays));
        $removed = $this->auditLogs->deleteOlderThan($limit);
        $this->logger->info('Registros antigos de auditoria removidos.', ['removed' => $removed]);

        return $removed;
    }
}
