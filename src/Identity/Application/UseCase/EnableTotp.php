<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidTotpCode;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;

final readonly class EnableTotp
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TotpAuthenticatorInterface $authenticator,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    /**
     * @throws InvalidTotpCode
     */
    public function __invoke(User $user, string $code): void
    {
        if (null === $user->getTotpSecret() || !$this->authenticator->checkCode($user, $code)) {
            throw new InvalidTotpCode();
        }

        $this->transaction->run(function () use ($user): void {
            $this->users->save($user->setIsTotpEnabled(true));
            $this->audit->record('update', 'User', $user->getId(), ['scope' => '2fa_enable']);
        });
    }
}
