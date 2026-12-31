<?php

declare(strict_types=1);

namespace App\AccessControl\Application\Validation;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class UniqueRoleName extends Constraint
{
    public string $message = 'Este identificador já está em uso.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
