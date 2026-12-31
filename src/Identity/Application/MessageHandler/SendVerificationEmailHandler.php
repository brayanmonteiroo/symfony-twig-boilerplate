<?php

declare(strict_types=1);

namespace App\Identity\Application\MessageHandler;

use App\Identity\Application\EmailVerifier;
use App\Identity\Application\Message\SendVerificationEmailMessage;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendVerificationEmailHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private EmailVerifier $emailVerifier,
    ) {
    }

    public function __invoke(SendVerificationEmailMessage $message): void
    {
        $user = $this->users->findById($message->userId);
        if (null === $user) {
            return;
        }

        $this->emailVerifier->sendVerificationToUser($user);
    }
}
