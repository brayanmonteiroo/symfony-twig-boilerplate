<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use Doctrine\ORM\QueryBuilder;

/**
 * Resolve ordenação de listagem a partir de uma whitelist.
 * Chaves e direções inválidas caem no padrão da página.
 */
final readonly class ListSort
{
    public function __construct(
        public string $key,
        public string $expression,
        public string $direction,
    ) {
    }

    /**
     * @param array<string, string> $columns chave pública => expressão DQL
     */
    public static function resolve(
        ?string $sort,
        ?string $direction,
        array $columns,
        string $defaultKey,
        string $defaultDirection = 'ASC',
    ): self {
        $requested = \is_string($sort) ? $sort : '';
        $valid = isset($columns[$requested]);
        $key = $valid ? $requested : $defaultKey;
        $dir = strtoupper((string) $direction);
        if (!$valid || ('ASC' !== $dir && 'DESC' !== $dir)) {
            $dir = 'DESC' === strtoupper($defaultDirection) ? 'DESC' : 'ASC';
        }

        return new self($key, $columns[$key], $dir);
    }

    public function order(QueryBuilder $qb, string $idExpression): void
    {
        $qb->orderBy($this->expression, $this->direction)
            ->addOrderBy($idExpression, $this->direction);
    }
}
