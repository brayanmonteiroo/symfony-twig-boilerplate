<?php

declare(strict_types=1);

namespace App\AccessControl\Application\Validation;

use App\AccessControl\Application\Dto\RoleInput;
use App\AccessControl\Domain\Repository\RoleRepositoryInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class UniqueRoleNameValidator extends ConstraintValidator
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueRoleName) {
            throw new UnexpectedTypeException($constraint, UniqueRoleName::class);
        }
        if (!$value instanceof RoleInput) {
            throw new UnexpectedValueException($value, RoleInput::class);
        }
        if ('' === $value->name) {
            return;
        }

        $existing = $this->roles->findOneByName($value->name);
        if (null !== $existing && $existing->getId() !== $value->id) {
            $this->context->buildViolation($constraint->message)->atPath('name')->addViolation();
        }
    }
}
