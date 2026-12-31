<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;
use Symfony\Component\Messenger\Event\WorkerStoppedEvent;

/**
 * Mantém um arquivo local atualizado enquanto o worker roda, para o healthcheck do container.
 */
#[AsEventListener(event: WorkerStartedEvent::class, method: 'touch')]
#[AsEventListener(event: WorkerRunningEvent::class, method: 'touch')]
#[AsEventListener(event: WorkerStoppedEvent::class, method: 'clear')]
final class WorkerHeartbeatListener
{
    private const int INTERVAL = 5;

    private int $lastTouch = 0;

    public function __construct(
        #[Autowire(param: 'app.worker_heartbeat_file')]
        private readonly string $file,
    ) {
    }

    public function touch(): void
    {
        $now = time();
        if ('' === $this->file || $now - $this->lastTouch < self::INTERVAL) {
            return;
        }

        touch($this->file);
        $this->lastTouch = $now;
    }

    public function clear(): void
    {
        if ('' !== $this->file && is_file($this->file)) {
            unlink($this->file);
        }
        $this->lastTouch = 0;
    }
}
