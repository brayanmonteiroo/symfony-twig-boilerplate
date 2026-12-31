<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Infrastructure\Persistence\UserRepository;

final readonly class IdentitySummary
{
    public function __construct(
        private UserRepository $users,
    ) {
    }

    public function countUsers(): int
    {
        return $this->users->count([]);
    }
}
