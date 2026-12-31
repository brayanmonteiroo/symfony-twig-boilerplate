<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\PasswordConfirmation;
use App\Identity\Application\RecoveryCodes;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\AccountRuleViolation;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class RegenerateRecoveryCodes
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordConfirmation $confirmation,
        private RecoveryCodes $recoveryCodes,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    /**
     * @return list<string>
     */
    public function __invoke(User $user, #[\SensitiveParameter] string $currentPassword): array
    {
        if (!$user->isTotpEnabled()) {
            throw new AccountRuleViolation('Ative o 2FA antes de gerar códigos de recuperação.');
        }
        $this->confirmation->confirm($user, $currentPassword);

        return $this->transaction->run(function () use ($user): array {
            $codes = $this->recoveryCodes->generate($user);
            $this->users->save($user);
            $this->audit->record('update', 'User', $user->getId(), ['scope' => '2fa_recovery_codes']);

            return $codes;
        });
    }
}
