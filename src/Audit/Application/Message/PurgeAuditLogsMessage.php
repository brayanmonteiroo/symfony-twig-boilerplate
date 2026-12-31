<?php

declare(strict_types=1);

namespace App\Audit\Application\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final readonly class PurgeAuditLogsMessage
{
    public function __construct(
        public int $retentionDays = 365,
    ) {
    }
}
