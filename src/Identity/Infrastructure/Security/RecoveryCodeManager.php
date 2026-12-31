<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\RecoveryCodes;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Backup\BackupCodeManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class RecoveryCodeManager implements BackupCodeManagerInterface
{
    public function __construct(
        private RecoveryCodes $codes,
        private UserRepositoryInterface $users,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
        private RequestStack $requestStack,
    ) {
    }

    public function isBackupCode(object $user, #[\SensitiveParameter] string $code): bool
    {
        return $user instanceof User && $this->codes->isValid($user, $code);
    }

    public function invalidateBackupCode(object $user, #[\SensitiveParameter] string $code): void
    {
        if (!$user instanceof User) {
            return;
        }

        $this->transaction->run(function () use ($user, $code): void {
            $this->codes->consume($user, $code);
            $this->users->save($user);
            $this->audit->record('recovery_code', 'User', $user->getId(), [
                'remaining' => \count($user->getRecoveryCodes()),
                'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
            ], $user->getEmail());
        });
    }
}
