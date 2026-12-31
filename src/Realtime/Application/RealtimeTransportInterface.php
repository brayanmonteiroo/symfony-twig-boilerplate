<?php

declare(strict_types=1);

namespace App\Realtime\Application;

interface RealtimeTransportInterface
{
    /**
     * @param list<string> $topics
     */
    public function send(string $id, array $topics, string $payload): void;
}
