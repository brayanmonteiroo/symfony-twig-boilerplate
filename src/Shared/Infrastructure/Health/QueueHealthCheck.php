<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use App\Shared\Application\Health\HealthCheckInterface;
use Zenstruck\Messenger\Monitor\Transports;

/**
 * Registrado uma vez por transporte em config/services.yaml.
 */
final readonly class QueueHealthCheck implements HealthCheckInterface
{
    public function __construct(
        private Transports $transports,
        private string $name,
        private string $transport,
        private int $maxMessages,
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
        $transport = $this->transports->get($this->transport);
        if (!$transport->isCountable()) {
            return;
        }

        $count = $transport->count();
        if ($count > $this->maxMessages) {
            throw new \RuntimeException(\sprintf('Transporte "%s" com %d mensagens (limite %d).', $this->transport, $count, $this->maxMessages));
        }
    }
}
