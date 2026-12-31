<?php

declare(strict_types=1);

namespace App\AccessControl\Application\Dto;

use App\AccessControl\Domain\Entity\Role;

/**
 * Quem executa uma ação administrativa.
 */
final readonly class Actor
{
    /**
     * @param list<Role> $roles
     */
    private function __construct(
        public ?int $id,
        public array $roles,
        public bool $system,
    ) {
    }

    /**
     * @param iterable<Role> $roles
     */
    public static function user(int $id, iterable $roles): self
    {
        return new self($id, array_values([...$roles]), false);
    }

    /**
     * Uso exclusivo de comandos de console e rotinas internas.
     */
    public static function system(): self
    {
        return new self(null, [], true);
    }

    public function isAdministrator(): bool
    {
        return $this->system || array_any($this->roles, static fn (Role $role): bool => $role->isAdministrator());
    }
}
