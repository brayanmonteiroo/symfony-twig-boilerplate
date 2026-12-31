<?php

declare(strict_types=1);

namespace App\Shared\Application\Health;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class HealthChecker
{
    /**
     * @param iterable<HealthCheckInterface> $checks
     */
    public function __construct(
        #[AutowireIterator(HealthCheckInterface::TAG)]
        private iterable $checks,
        private LoggerInterface $logger,
    ) {
    }

    public function run(string $group): HealthReport
    {
        $healthy = true;
        $results = [];

        foreach ($this->checks as $check) {
            if ($check->group() !== $group) {
                continue;
            }

            try {
                $check->check();
                $results[$check->name()] = 'ok';
            } catch (\Throwable $e) {
                $healthy = false;
                $results[$check->name()] = 'error';
                $this->logger->error('Healthcheck "{check}" falhou: {reason}', ['check' => $check->name(), 'reason' => $e->getMessage()]);
            }
        }

        return new HealthReport($healthy, $results);
    }
}
