<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use App\Shared\Application\Health\HealthCheckInterface;
use App\Shared\Application\SafeStoragePath;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class StorageHealthCheck implements HealthCheckInterface
{
    public function __construct(
        #[Target('default.storage')]
        private FilesystemOperator $storage,
    ) {
    }

    public function name(): string
    {
        return 'storage';
    }

    public function group(): string
    {
        return self::GROUP_APP;
    }

    public function check(): void
    {
        $path = '.health/'.bin2hex(random_bytes(8));
        SafeStoragePath::assertSafe($path);

        try {
            $this->storage->write($path, 'ok');
            if ('ok' !== $this->storage->read($path)) {
                throw new \RuntimeException('Storage indisponível.');
            }
        } catch (\Throwable) {
            throw new \RuntimeException('Storage indisponível.');
        } finally {
            try {
                if ($this->storage->fileExists($path)) {
                    $this->storage->delete($path);
                }
            } catch (\Throwable) {
            }
        }
    }
}
