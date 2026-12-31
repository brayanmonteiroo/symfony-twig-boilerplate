<?php

declare(strict_types=1);

namespace App\AccessControl\Application\UseCase;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\Dto\RoleInput;
use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\Repository\PermissionRepositoryInterface;
use App\AccessControl\Domain\Repository\RoleRepositoryInterface;
use App\Audit\Application\AuditRecorder;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class CreateRole
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PermissionRepositoryInterface $permissions,
        private PrivilegeGuard $guard,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(RoleInput $input, Actor $actor): Role
    {
        $permissions = $this->permissions->findByIds($input->permissions);
        $names = array_map(static fn (Permission $p): string => $p->getName(), $permissions);
        $this->guard->assertCanWriteRole($actor, $input->name, $names);

        return $this->transaction->run(function () use ($input, $permissions, $names): Role {
            $role = new Role($input->name, $input->label);
            $role->syncPermissions($permissions);
            $this->roles->save($role);
            $this->audit->record('create', 'Role', $role->getId(), ['name' => $role->getName(), 'permissions' => $names]);

            return $role;
        });
    }
}
