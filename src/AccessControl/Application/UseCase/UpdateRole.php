<?php

declare(strict_types=1);

namespace App\AccessControl\Application\UseCase;

use App\AccessControl\Application\Dto\RoleInput;
use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\Repository\PermissionRepositoryInterface;
use App\AccessControl\Domain\Repository\RoleRepositoryInterface;
use App\Audit\Application\AuditRecorder;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class UpdateRole
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PermissionRepositoryInterface $permissions,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(Role $role, RoleInput $input): void
    {
        $this->transaction->run(function () use ($role, $input): void {
            $permissions = $this->permissions->findByIds($input->permissions);
            $role->setName($input->name)->setLabel($input->label)->syncPermissions($permissions);
            $this->roles->save($role);
            $this->audit->record('update', 'Role', $role->getId(), [
                'name' => $role->getName(),
                'permissions' => array_map(static fn (Permission $p): string => $p->getName(), $permissions),
            ]);
        });
    }
}
