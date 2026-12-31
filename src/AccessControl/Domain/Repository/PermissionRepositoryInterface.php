<?php

declare(strict_types=1);

namespace App\AccessControl\Domain\Repository;

use App\AccessControl\Domain\Entity\Permission;

interface PermissionRepositoryInterface
{
    public function findOneByName(string $name): ?Permission;

    /**
     * @return list<Permission>
     */
    public function findAllOrdered(): array;

    /**
     * @param list<int> $ids
     *
     * @return list<Permission>
     */
    public function findByIds(array $ids): array;

    public function save(Permission $permission, bool $flush = true): void;
}
