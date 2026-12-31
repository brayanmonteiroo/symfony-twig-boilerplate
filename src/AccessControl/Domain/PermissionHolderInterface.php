<?php

declare(strict_types=1);

namespace App\AccessControl\Domain;

interface PermissionHolderInterface
{
    public function isActive(): bool;

    public function hasPermission(string $permissionName): bool;
}
