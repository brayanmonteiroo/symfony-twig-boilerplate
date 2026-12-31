<?php

declare(strict_types=1);

namespace App\AccessControl\Application\UseCase;

use App\AccessControl\Application\PermissionCatalog;
use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\Repository\PermissionRepositoryInterface;
use App\AccessControl\Domain\Repository\RoleRepositoryInterface;
use App\AccessControl\Domain\RoleName;
use App\Shared\Application\TransactionRunnerInterface;

/**
 * Garante que o catálogo de permissões exista e que o papel administrador tenha todas.
 */
final readonly class SyncPermissions
{
    public function __construct(
        private PermissionCatalog $catalog,
        private PermissionRepositoryInterface $permissions,
        private RoleRepositoryInterface $roles,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(): Role
    {
        return $this->transaction->run(function (): Role {
            $existing = [];
            foreach ($this->permissions->findAllOrdered() as $permission) {
                $existing[$permission->getName()] = $permission;
            }

            $synced = [];
            foreach ($this->catalog->all() as $name) {
                $permission = $existing[$name->value] ?? new Permission($name->value, $name->label());
                $this->permissions->save($permission->setLabel($name->label()), false);
                $synced[] = $permission;
            }

            $admin = RoleName::Administrator;
            $role = $this->roles->findOneByName($admin->value) ?? new Role($admin->value, $admin->label());
            $role->setLabel($admin->label())->syncPermissions($synced);
            $this->roles->save($role);

            return $role;
        });
    }
}
