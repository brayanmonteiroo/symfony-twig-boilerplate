<?php

declare(strict_types=1);

namespace App\Shared\Application\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final readonly class PurgeMessengerHistoryMessage
{
    public function __construct(
        public int $retentionDays = 30,
    ) {
    }
}
