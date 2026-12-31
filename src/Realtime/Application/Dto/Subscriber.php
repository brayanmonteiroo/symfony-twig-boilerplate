<?php

declare(strict_types=1);

namespace App\Realtime\Application\Dto;

/**
 * Usuário autenticado visto pela camada de tempo real.
 */
final readonly class Subscriber
{
    /**
     * @param \Closure(string): bool $can
     */
    public function __construct(
        public int $id,
        public string $name,
        private \Closure $can,
    ) {
    }

    public function can(string $permission): bool
    {
        return ($this->can)($permission);
    }

    /**
     * @return array{id: int, name: string}
     */
    public function toPresence(): array
    {
        return ['id' => $this->id, 'name' => $this->name];
    }
}
