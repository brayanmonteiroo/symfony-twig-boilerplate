<?php

declare(strict_types=1);

namespace App\AccessControl\Application\Dto;

use App\AccessControl\Application\Validation\UniqueRoleName;
use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueRoleName]
final class RoleInput
{
    public ?int $id = null;

    #[Assert\NotBlank(message: 'Informe o identificador.')]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(pattern: '/^[a-z0-9_]+$/', message: 'Use apenas letras minúsculas, números e underscore.')]
    public string $name = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    public string $label = '';

    /** @var list<int> */
    public array $permissions = [];

    public static function fromRole(Role $role): self
    {
        $input = new self();
        $input->id = $role->getId();
        $input->name = $role->getName();
        $input->label = $role->getLabel();
        $input->permissions = array_values(array_map(static fn (Permission $p): int => (int) $p->getId(), $role->getPermissions()->toArray()));

        return $input;
    }
}
