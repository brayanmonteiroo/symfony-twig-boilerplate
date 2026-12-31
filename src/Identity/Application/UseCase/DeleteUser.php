<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\CannotDeleteOwnAccount;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class DeleteUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    /**
     * @throws CannotDeleteOwnAccount
     */
    public function __invoke(User $user, User $actor): void
    {
        if ($actor->getId() === $user->getId()) {
            throw new CannotDeleteOwnAccount();
        }

        $this->transaction->run(function () use ($user): void {
            $id = $user->getId();
            $this->users->remove($user);
            $this->audit->record('delete', 'User', $id, ['email' => $user->getEmail()]);
        });
    }
}
