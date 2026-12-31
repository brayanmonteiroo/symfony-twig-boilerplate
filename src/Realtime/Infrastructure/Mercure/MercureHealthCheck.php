<?php

declare(strict_types=1);

namespace App\Realtime\Infrastructure\Mercure;

use App\Realtime\Domain\Repository\OutboxRepositoryInterface;
use App\Shared\Application\Health\HealthCheckInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class MercureHealthCheck implements HealthCheckInterface
{
    public function __construct(
        #[Autowire(param: 'app.realtime.enabled')]
        private bool $enabled,
        #[Autowire(param: 'app.health.workers_required')]
        private bool $required,
        private MercureGateway $gateway,
        private OutboxRepositoryInterface $outbox,
        private ClockInterface $clock,
    ) {
    }

    public function name(): string
    {
        return 'realtime';
    }

    public function group(): string
    {
        return self::GROUP_WORKERS;
    }

    public function check(): void
    {
        if (!$this->enabled || !$this->required) {
            return;
        }

        $this->gateway->ping();
        $stuck = $this->outbox->countPending($this->clock->now()->modify('-5 minutes'));
        if ($stuck > 0) {
            throw new \RuntimeException(\sprintf('%d eventos de tempo real pendentes há mais de 5 minutos.', $stuck));
        }
    }
}
