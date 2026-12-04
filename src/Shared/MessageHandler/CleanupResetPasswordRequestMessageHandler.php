<?php

declare(strict_types=1);

namespace App\Shared\MessageHandler;

use App\Identity\Infrastructure\Persistence\ResetPasswordRequestRepository;
use App\Shared\Message\CleanupResetPasswordRequestMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class CleanupResetPasswordRequestMessageHandler
{
    public function __construct(
        private readonly ResetPasswordRequestRepository $repository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(CleanupResetPasswordRequestMessage $message): void
    {
        $removed = $this->repository->removeExpiredResetPasswordRequests();
        $this->logger->info('Pedidos de reset de senha expirados removidos.', [
            'removed' => $removed,
        ]);
    }
}
