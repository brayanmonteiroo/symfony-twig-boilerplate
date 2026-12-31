<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Application\PaginatedResult;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;

/**
 * Paginação Doctrine sem N+1 e sem LIMIT quebrado em fetch-join de coleções.
 *
 * Use `$fetchJoinCollection = true` quando o QueryBuilder fizer `leftJoin` + `addSelect`
 * de associações to-many usadas na listagem (ex.: user.roles).
 */
final class QueryPaginator
{
    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return PaginatedResult<T>
     */
    public static function fromQueryBuilder(
        QueryBuilder $qb,
        string $class,
        int $page,
        int $perPage,
        bool $fetchJoinCollection = false,
    ): PaginatedResult {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $query = $qb->getQuery();

        /** @var OffsetPaginator<T> $paginator */
        $paginator = new OffsetPaginator($fetchJoinCollection);

        if ($page > 1) {
            $total = $paginator->getTotalCount($query);
            $page = max(1, min($page, (int) ceil($total / $perPage)));
            $result = $paginator->paginate($query, Window::fromPageNumberAndSize($page, $perPage));
        } else {
            $result = $paginator->paginate($query, Window::fromPageNumberAndSize(1, $perPage));
            $count = \count($result->getItems());
            $total = $count < $perPage ? $count : $paginator->getTotalCount($query);
        }

        return new PaginatedResult(array_values($result->getItems()), $total, $page, $perPage);
    }

    /**
     * Padrão LIKE "contém" com curingas escapados. Use com ESCAPE '!'.
     */
    public static function contains(?string $term): ?string
    {
        $term = mb_strtolower(mb_substr(trim($term ?? ''), 0, 100));

        return '' === $term ? null : '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }
}
