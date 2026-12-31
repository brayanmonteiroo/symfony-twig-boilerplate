<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Identity\Application\EmailVerifier;
use App\Identity\Domain\Repository\UserRepositoryInterface;

final readonly class ConfirmEmail
{
    public function __construct(
        private UserRepositoryInterface $users,
        private EmailVerifier $emailVerifier,
    ) {
    }

    /**
     * @return bool false quando o usuário não existe
     *
     * @throws \App\Identity\Domain\Exception\InvalidEmailVerification
     */
    public function __invoke(int $userId, string $signedUrl): bool
    {
        $user = $this->users->findById($userId);
        if (null === $user) {
            return false;
        }

        $this->emailVerifier->validate($signedUrl, $user);
        $this->users->save($user->setIsVerified(true));

        return true;
    }
}
