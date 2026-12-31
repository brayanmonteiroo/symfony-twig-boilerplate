<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Domain\Repository\PermissionRepositoryInterface;

final readonly class PermissionDirectory
{
    public function __construct(
        private PermissionRepositoryInterface $permissions,
    ) {
    }

    /**
     * @return array<string, array<string, int>> grupo => [rótulo => id]
     */
    public function groupedChoices(): array
    {
        $choices = [];
        foreach ($this->permissions->findAllOrdered() as $permission) {
            $group = explode('.', $permission->getName(), 2)[0];
            $label = isset($choices[$group][$permission->getLabel()]) ? $permission->getName() : $permission->getLabel();
            $choices[$group][$label] = (int) $permission->getId();
        }

        return $choices;
    }
}
