<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Domain\Repository\PermissionRepositoryInterface;

final readonly class PermissionDirectory
{
    public function __construct(
        private PermissionRepositoryInterface $permissions,
        private PermissionCatalog $catalog,
        private PrivilegeGuard $guard,
    ) {
    }

    /**
     * Segue a ordem do catálogo, que acompanha a sidebar. A permissão de menu vem primeiro.
     *
     * @return array<string, array<string, int>> grupo => [rótulo => id]
     */
    public function groupedChoices(Actor $actor): array
    {
        $stored = [];
        foreach ($this->permissions->findAllOrdered() as $permission) {
            if ($this->guard->holds($actor, [$permission->getName()])) {
                $stored[$permission->getName()] = $permission;
            }
        }

        $choices = [];
        foreach ($this->catalog->groups() as $group => $names) {
            usort($names, static fn (PermissionName $a, PermissionName $b): int => str_ends_with($b->value, '.sidebar') <=> str_ends_with($a->value, '.sidebar'));
            foreach ($names as $name) {
                if (isset($stored[$name->value])) {
                    $choices[$group][$stored[$name->value]->getLabel()] = (int) $stored[$name->value]->getId();
                    unset($stored[$name->value]);
                }
            }
        }
        foreach ($stored as $permission) {
            $choices['Outras'][$permission->getName()] = (int) $permission->getId();
        }

        return $choices;
    }
}
