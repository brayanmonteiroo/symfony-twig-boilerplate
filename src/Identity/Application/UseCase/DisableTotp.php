<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class DisableTotp
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(User $user): void
    {
        $this->transaction->run(function () use ($user): void {
            $this->users->save($user->setIsTotpEnabled(false)->setTotpSecret(null));
            $this->audit->record('update', 'User', $user->getId(), ['scope' => '2fa_disable']);
        });
    }
}
