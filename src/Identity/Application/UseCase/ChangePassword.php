<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\PasswordConfirmation;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Realtime\Application\RealtimeSessions;
use App\Shared\Application\TransactionRunnerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class ChangePassword
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordConfirmation $confirmation,
        private UserPasswordHasherInterface $passwordHasher,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
        private RealtimeSessions $sessions,
    ) {
    }

    public function __invoke(User $user, #[\SensitiveParameter] string $currentPassword, #[\SensitiveParameter] string $plainPassword): void
    {
        $this->confirmation->confirm($user, $currentPassword);
        $hash = $this->passwordHasher->hashPassword($user, $plainPassword);

        $this->transaction->run(function () use ($user, $hash): void {
            $this->users->save($user->setPassword($hash));
            $this->audit->record('update', 'User', $user->getId(), ['scope' => 'password']);
            $this->sessions->refresh((int) $user->getId());
        });
    }
}
