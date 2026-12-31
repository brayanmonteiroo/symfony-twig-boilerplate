<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;

final readonly class CancelEmailChange
{
    public function __construct(
        private UserRepositoryInterface $users,
    ) {
    }

    public function __invoke(User $user): void
    {
        $this->users->save($user->setPendingEmail(null));
    }
}
