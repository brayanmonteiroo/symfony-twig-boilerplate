<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidCurrentPassword;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final readonly class PasswordConfirmation
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        #[Target('password_confirmation')]
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    /**
     * @throws InvalidCurrentPassword
     */
    public function confirm(User $user, #[\SensitiveParameter] ?string $password): void
    {
        $limiter = $this->limiter->create((string) $user->getId());
        if (!$limiter->consume()->isAccepted()) {
            throw new InvalidCurrentPassword('Muitas tentativas. Aguarde alguns minutos e tente de novo.');
        }
        if (null === $password || '' === $password || !$this->passwordHasher->isPasswordValid($user, $password)) {
            throw new InvalidCurrentPassword();
        }
        $limiter->reset();
    }
}
