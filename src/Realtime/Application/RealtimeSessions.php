<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Domain\Topic;

final readonly class RealtimeSessions
{
    public function __construct(private RealtimePublisherInterface $publisher)
    {
    }

    /**
     * Força os navegadores dos usuários a pedir nova autorização.
     */
    public function refresh(int ...$userIds): void
    {
        foreach (array_chunk(array_values(array_unique($userIds)), 50) as $chunk) {
            $this->publisher->publish(array_map(Topic::user(...), $chunk), new RealtimeEvent(RealtimeEvent::RECONNECT));
        }
    }
}
