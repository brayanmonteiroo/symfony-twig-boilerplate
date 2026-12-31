<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\PasswordConfirmation;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class DisableTotp
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordConfirmation $confirmation,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(User $user, #[\SensitiveParameter] string $currentPassword): void
    {
        $this->confirmation->confirm($user, $currentPassword);

        $this->transaction->run(function () use ($user): void {
            $this->users->save($user->setIsTotpEnabled(false)->setTotpSecret(null)->setRecoveryCodes([]));
            $this->audit->record('update', 'User', $user->getId(), ['scope' => '2fa_disable']);
        });
    }
}
