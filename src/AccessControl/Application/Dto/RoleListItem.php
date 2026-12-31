<?php

declare(strict_types=1);

namespace App\AccessControl\Application\Dto;

final readonly class RoleListItem
{
    public function __construct(
        public int $id,
        public string $name,
        public string $label,
        public int $permissionCount,
    ) {
    }
}
