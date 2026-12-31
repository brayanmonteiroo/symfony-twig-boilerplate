<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Application\PaginatedResult;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * Paginação Doctrine sem N+1 e sem LIMIT quebrado em fetch-join de coleções.
 *
 * Use `$fetchJoinCollection = true` quando o QueryBuilder fizer `leftJoin` + `addSelect`
 * de associações to-many usadas na listagem (ex.: user.roles, role.permissions).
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

        $query = $qb->getQuery()
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        $paginator = new Paginator($query, $fetchJoinCollection);
        $total = \count($paginator);

        $items = [];
        foreach ($paginator as $item) {
            if (!$item instanceof $class) {
                throw new \LogicException(\sprintf('Esperado %s, recebido %s.', $class, get_debug_type($item)));
            }
            $items[] = $item;
        }

        return new PaginatedResult($items, $total, $page, $perPage);
    }
}
