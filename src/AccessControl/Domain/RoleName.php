<?php

declare(strict_types=1);

namespace App\AccessControl\Domain;

enum RoleName: string
{
    case Administrator = 'administrator';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrador',
        };
    }

    public function securityRole(): string
    {
        return 'ROLE_'.strtoupper($this->value);
    }
}
