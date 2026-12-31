<?php

declare(strict_types=1);

namespace App\Identity\Application\MessageHandler;

use App\Identity\Application\EmailVerifier;
use App\Identity\Application\Message\SendEmailChangedNoticeMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendEmailChangedNoticeHandler
{
    public function __construct(private EmailVerifier $emailVerifier)
    {
    }

    public function __invoke(SendEmailChangedNoticeMessage $message): void
    {
        $this->emailVerifier->notifyEmailChanged($message->previousEmail);
    }
}
