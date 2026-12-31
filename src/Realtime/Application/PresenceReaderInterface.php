<?php

declare(strict_types=1);

namespace App\Realtime\Application;

interface PresenceReaderInterface
{
    /**
     * @return list<array{id: int, name: string}>
     */
    public function members(string $topic): array;
}
