<?php

declare(strict_types=1);

namespace App\Shared\Application;

/**
 * @template-covariant T of object
 */
final readonly class PaginatedResult
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {
    }

    public function totalPages(): int
    {
        if ($this->total <= 0) {
            return 1;
        }

        return (int) max(1, (int) ceil($this->total / $this->perPage));
    }

    public function isEmpty(): bool
    {
        return [] === $this->items;
    }
}
