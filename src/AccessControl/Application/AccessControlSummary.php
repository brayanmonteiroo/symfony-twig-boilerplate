<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Infrastructure\Persistence\RoleRepository;

final readonly class AccessControlSummary
{
    public function __construct(
        private RoleRepository $roles,
    ) {
    }

    public function countRoles(): int
    {
        return $this->roles->count([]);
    }
}
