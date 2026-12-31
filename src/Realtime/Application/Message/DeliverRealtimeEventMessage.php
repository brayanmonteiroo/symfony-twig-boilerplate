<?php

declare(strict_types=1);

namespace App\Realtime\Application\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('transactional')]
final readonly class DeliverRealtimeEventMessage
{
    public function __construct(public string $eventId)
    {
    }
}
