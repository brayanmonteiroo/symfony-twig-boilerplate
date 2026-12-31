<?php

declare(strict_types=1);

namespace App\Identity\Application\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('transactional')]
final readonly class SendVerificationEmailMessage
{
    public function __construct(
        public int $userId,
    ) {
    }
}
