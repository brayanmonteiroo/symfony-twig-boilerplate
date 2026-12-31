<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Domain\Repository\PermissionRepositoryInterface;

final readonly class PermissionDirectory
{
    public function __construct(
        private PermissionRepositoryInterface $permissions,
        private PrivilegeGuard $guard,
    ) {
    }

    /**
     * @return array<string, array<string, int>> grupo => [rótulo => id]
     */
    public function groupedChoices(Actor $actor): array
    {
        $choices = [];
        foreach ($this->permissions->findAllOrdered() as $permission) {
            if (!$this->guard->holds($actor, [$permission->getName()])) {
                continue;
            }
            $group = explode('.', $permission->getName(), 2)[0];
            $label = isset($choices[$group][$permission->getLabel()]) ? $permission->getName() : $permission->getLabel();
            $choices[$group][$label] = (int) $permission->getId();
        }

        return $choices;
    }
}
