<?php

declare(strict_types=1);

namespace App\AccessControl\Application\UseCase;

use App\AccessControl\Application\Dto\RoleInput;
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
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(RoleInput $input): Role
    {
        return $this->transaction->run(function () use ($input): Role {
            $role = new Role($input->name, $input->label);
            $role->syncPermissions($this->permissions->findByIds($input->permissions));
            $this->roles->save($role);
            $this->audit->record('create', 'Role', $role->getId(), ['name' => $role->getName()]);

            return $role;
        });
    }
}
