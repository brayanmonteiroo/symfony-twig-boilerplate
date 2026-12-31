<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Identity\Application\TotpSecretCipherInterface;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;

final readonly class PrepareTotp
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TotpAuthenticatorInterface $authenticator,
        private TotpSecretCipherInterface $cipher,
    ) {
    }

    /**
     * @return string|null URI otpauth, ou null se o 2FA já estiver ativo
     */
    public function __invoke(User $user): ?string
    {
        if ($user->isTotpEnabled()) {
            return null;
        }

        if (null === $user->getTotpSecret()) {
            $this->users->save($user->setTotpSecret($this->cipher->encrypt($this->authenticator->generateSecret())));
        }

        return $this->authenticator->getQRContent($user);
    }
}
