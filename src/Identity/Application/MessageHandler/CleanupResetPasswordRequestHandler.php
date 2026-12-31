<?php

declare(strict_types=1);

namespace App\Identity\Application\MessageHandler;

use App\Identity\Application\Message\CleanupResetPasswordRequestMessage;
use App\Identity\Domain\Repository\ResetPasswordRequestRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class CleanupResetPasswordRequestHandler
{
    public function __construct(
        private ResetPasswordRequestRepositoryInterface $repository,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(CleanupResetPasswordRequestMessage $message): int
    {
        $removed = $this->repository->removeExpiredResetPasswordRequests();
        $this->logger->info('Pedidos de reset de senha expirados removidos.', ['removed' => $removed]);

        return $removed;
    }
}
