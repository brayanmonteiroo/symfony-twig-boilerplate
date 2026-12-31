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
use App\Realtime\Application\RealtimeSessions;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class UpdateRole
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PermissionRepositoryInterface $permissions,
        private PrivilegeGuard $guard,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
        private RealtimeSessions $sessions,
    ) {
    }

    public function __invoke(Role $role, RoleInput $input, Actor $actor): void
    {
        $this->guard->assertCanManageRole($actor, $role);
        $permissions = $this->permissions->findByIds($input->permissions);
        $names = array_map(static fn (Permission $p): string => $p->getName(), $permissions);
        $this->guard->assertCanWriteRole($actor, $input->name, $names);

        $this->transaction->run(function () use ($role, $input, $permissions, $names): void {
            $before = $role->getPermissionNames();
            $role->setName($input->name)->setLabel($input->label)->syncPermissions($permissions);
            $this->roles->save($role);
            if ([] !== array_diff($before, $names) || [] !== array_diff($names, $before)) {
                $this->sessions->refresh(...$this->roles->findUserIds($role));
            }
            $this->audit->record('update', 'Role', $role->getId(), [
                'name' => $role->getName(),
                'permissions' => $names,
                'permissions_before' => $before,
            ]);
        });
    }
}
