<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\Repository\RoleRepositoryInterface;

/**
 * Leitura de papéis para outros módulos.
 */
final readonly class RoleDirectory
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PrivilegeGuard $guard,
    ) {
    }

    /**
     * @return array<string, int> rótulo => id
     */
    public function choices(Actor $actor): array
    {
        $choices = [];
        foreach ($this->roles->findAllWithPermissions() as $role) {
            if (!$this->guard->covers($actor, [$role])) {
                continue;
            }
            $label = isset($choices[$role->getLabel()]) ? \sprintf('%s (%s)', $role->getLabel(), $role->getName()) : $role->getLabel();
            $choices[$label] = (int) $role->getId();
        }

        return $choices;
    }

    /**
     * @return array<string, int> rótulo => id, sem filtro de privilégio, para telas de visualização
     */
    public function allChoices(): array
    {
        return $this->choices(Actor::system());
    }

    /**
     * @param list<int> $ids
     *
     * @return list<Role>
     */
    public function findByIds(array $ids): array
    {
        return $this->roles->findByIds($ids);
    }

    public function findByName(string $name): ?Role
    {
        return $this->roles->findOneByName($name);
    }
}
