<?php

declare(strict_types=1);

namespace App\Identity\Application\Validation;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class UniqueEmail extends Constraint
{
    public string $message = 'Este e-mail já está em uso.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
