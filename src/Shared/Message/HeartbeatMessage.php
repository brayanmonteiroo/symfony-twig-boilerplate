<?php

declare(strict_types=1);

namespace App\Shared\Message;

final class HeartbeatMessage
{
    public function __construct(
        public readonly string $source = 'scheduler',
    ) {
    }
}
