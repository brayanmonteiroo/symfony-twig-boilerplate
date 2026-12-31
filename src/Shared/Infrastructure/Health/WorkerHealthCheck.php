<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use App\Shared\Application\Health\HealthCheckInterface;
use Zenstruck\Messenger\Monitor\Workers;

/**
 * Registrado uma vez por processo em config/services.yaml.
 */
final readonly class WorkerHealthCheck implements HealthCheckInterface
{
    public function __construct(
        private Workers $workers,
        private string $name,
        private string $transport,
        private bool $required,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function group(): string
    {
        return self::GROUP_WORKERS;
    }

    public function check(): void
    {
        if ($this->required && [] === $this->workers->forTransport($this->transport)) {
            throw new \RuntimeException(\sprintf('Nenhum worker consumindo "%s".', $this->transport));
        }
    }
}
