<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use App\Shared\Application\Health\HealthCheckInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;

/**
 * Registrado em config/services.yaml. Adicione outro registro para cada instância Redis extra.
 */
final readonly class RedisHealthCheck implements HealthCheckInterface
{
    public function __construct(
        private string $name,
        #[\SensitiveParameter]
        private string $dsn,
        #[\SensitiveParameter]
        private ?string $sharedWith = null,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function group(): string
    {
        return self::GROUP_APP;
    }

    public function check(): void
    {
        if (null !== $this->sharedWith && parse_url($this->dsn, \PHP_URL_HOST) === parse_url($this->sharedWith, \PHP_URL_HOST) && parse_url($this->dsn, \PHP_URL_PORT) === parse_url($this->sharedWith, \PHP_URL_PORT)) {
            return;
        }

        $redis = RedisAdapter::createConnection($this->dsn, ['timeout' => 1, 'read_timeout' => 1, 'lazy' => false]);
        if (!$redis instanceof \Redis) {
            throw new \RuntimeException('Tipo de conexão Redis não suportado pelo healthcheck.');
        }

        try {
            if (false === $redis->ping()) {
                throw new \RuntimeException('Redis não respondeu ao PING.');
            }
        } finally {
            $redis->close();
        }
    }
}
