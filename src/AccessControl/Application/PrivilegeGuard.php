<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\Exception\PrivilegeDenied;
use App\AccessControl\Domain\RoleName;

final readonly class PrivilegeGuard
{
    /**
     * @param iterable<Role> $roles
     */
    public function covers(Actor $actor, iterable $roles): bool
    {
        if ($actor->isAdministrator()) {
            return true;
        }

        $permissions = [];
        foreach ($roles as $role) {
            if ($role->isAdministrator()) {
                return false;
            }
            array_push($permissions, ...$role->getPermissionNames());
        }

        return $this->holds($actor, $permissions);
    }

    /**
     * @param iterable<string> $permissions
     */
    public function holds(Actor $actor, iterable $permissions): bool
    {
        if ($actor->isAdministrator()) {
            return true;
        }

        $owned = [];
        foreach ($actor->roles as $role) {
            $owned += array_flip($role->getPermissionNames());
        }
        foreach ($permissions as $permission) {
            if (!isset($owned[$permission])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param iterable<Role> $roles
     */
    public function assertCanGrant(Actor $actor, iterable $roles): void
    {
        if (!$this->covers($actor, $roles)) {
            throw new PrivilegeDenied('Você não pode conceder papéis com permissões que não possui.');
        }
    }

    /**
     * @param iterable<Role> $targetRoles
     */
    public function assertCanManageUser(Actor $actor, iterable $targetRoles): void
    {
        if (!$this->covers($actor, $targetRoles)) {
            throw new PrivilegeDenied('Você não pode gerenciar um usuário com mais permissões que as suas.');
        }
    }

    public function canManageRole(Actor $actor, Role $role): bool
    {
        return !$role->isAdministrator() && $this->covers($actor, [$role]);
    }

    public function assertCanManageRole(Actor $actor, Role $role): void
    {
        if ($role->isAdministrator()) {
            throw new PrivilegeDenied('O papel de administrador é protegido e não pode ser alterado.');
        }
        if (!$this->covers($actor, [$role])) {
            throw new PrivilegeDenied('Você não pode gerenciar um papel com permissões que não possui.');
        }
    }

    /**
     * @param iterable<string> $permissions
     */
    public function assertCanWriteRole(Actor $actor, string $name, iterable $permissions): void
    {
        if (RoleName::Administrator->value === $name) {
            throw new PrivilegeDenied('Este identificador é reservado.');
        }
        if (!$this->holds($actor, $permissions)) {
            throw new PrivilegeDenied('Você não pode conceder permissões que não possui.');
        }
    }
}
