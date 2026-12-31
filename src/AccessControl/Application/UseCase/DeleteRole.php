<?php

declare(strict_types=1);

namespace App\AccessControl\Application\UseCase;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\Exception\RoleInUse;
use App\AccessControl\Domain\Repository\RoleRepositoryInterface;
use App\Audit\Application\AuditRecorder;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class DeleteRole
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PrivilegeGuard $guard,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(Role $role, Actor $actor): void
    {
        $this->guard->assertCanManageRole($actor, $role);
        if ($this->roles->hasUsers($role)) {
            throw new RoleInUse();
        }

        $this->transaction->run(function () use ($role): void {
            $id = $role->getId();
            $this->roles->remove($role);
            $this->audit->record('delete', 'Role', $id, ['name' => $role->getName()]);
        });
    }
}
