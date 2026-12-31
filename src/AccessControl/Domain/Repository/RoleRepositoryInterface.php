<?php

declare(strict_types=1);

namespace App\AccessControl\Domain\Repository;

use App\AccessControl\Domain\Entity\Role;

interface RoleRepositoryInterface
{
    public function findOneByName(string $name): ?Role;

    /**
     * @param list<int> $ids
     *
     * @return list<Role>
     */
    public function findByIds(array $ids): array;

    /**
     * @return list<Role>
     */
    public function findAllWithPermissions(): array;

    /**
     * @return list<Role>
     */
    public function findAllOrdered(): array;

    public function hasUsers(Role $role): bool;

    public function save(Role $role, bool $flush = true): void;

    public function remove(Role $role, bool $flush = true): void;

    /**
     * @return list<int>
     */
    public function findUserIds(Role $role): array;
}
