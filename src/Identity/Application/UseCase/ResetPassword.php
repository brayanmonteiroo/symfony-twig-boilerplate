<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\PasswordReset;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Realtime\Application\RealtimeSessions;
use App\Shared\Application\TransactionRunnerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class ResetPassword
{
    public function __construct(
        private PasswordReset $passwordReset,
        private UserRepositoryInterface $users,
        private UserPasswordHasherInterface $passwordHasher,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
        private RealtimeSessions $sessions,
    ) {
    }

    public function __invoke(#[\SensitiveParameter] string $token, #[\SensitiveParameter] string $plainPassword): void
    {
        $user = $this->passwordReset->validate($token);
        $hash = $this->passwordHasher->hashPassword($user, $plainPassword);

        $this->transaction->run(function () use ($user, $token, $hash): void {
            $this->passwordReset->consume($token);
            $this->users->save($user->setPassword($hash));
            $this->audit->record('update', 'User', $user->getId(), ['scope' => 'password_reset'], $user->getEmail());
            $this->sessions->refresh((int) $user->getId());
        });
    }
}
