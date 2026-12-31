<?php

declare(strict_types=1);

namespace App\Identity\Application\Validation;

use App\Identity\Application\Dto\EmailInputInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class UniqueEmailValidator extends ConstraintValidator
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueEmail) {
            throw new UnexpectedTypeException($constraint, UniqueEmail::class);
        }
        if (!$value instanceof EmailInputInterface) {
            throw new UnexpectedValueException($value, EmailInputInterface::class);
        }
        if ('' === trim($value->getEmail())) {
            return;
        }

        $existing = $this->users->findOneByEmail($value->getEmail());
        if (null !== $existing && $existing->getId() !== $value->getUserId()) {
            $this->context->buildViolation($constraint->message)->atPath('email')->addViolation();
        }
    }
}
