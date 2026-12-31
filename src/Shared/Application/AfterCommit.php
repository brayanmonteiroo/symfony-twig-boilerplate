<?php

declare(strict_types=1);

namespace App\Shared\Application;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Agenda efeitos colaterais para depois do commit da transação mais externa.
 */
final class AfterCommit implements ResetInterface
{
    private int $depth = 0;

    /** @var list<\Closure(): void> */
    private array $callbacks = [];

    /**
     * @param \Closure(): void $callback
     */
    public function defer(\Closure $callback): void
    {
        if (0 === $this->depth) {
            $callback();

            return;
        }
        $this->callbacks[] = $callback;
    }

    public function begin(): void
    {
        ++$this->depth;
    }

    public function commit(): void
    {
        if (0 === --$this->depth) {
            $callbacks = $this->callbacks;
            $this->callbacks = [];
            foreach ($callbacks as $callback) {
                $callback();
            }
        }
    }

    public function rollback(): void
    {
        if (0 === --$this->depth) {
            $this->callbacks = [];
        }
    }

    public function reset(): void
    {
        $this->depth = 0;
        $this->callbacks = [];
    }
}
