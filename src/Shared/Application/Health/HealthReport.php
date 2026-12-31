<?php

declare(strict_types=1);

namespace App\Shared\Application\Health;

final readonly class HealthReport
{
    /**
     * @param array<string, string> $checks
     */
    public function __construct(
        public bool $healthy,
        public array $checks,
    ) {
    }
}
