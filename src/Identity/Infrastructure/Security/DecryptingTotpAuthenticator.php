<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\TotpSecretCipherInterface;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

/**
 * Decifra o segredo TOTP apenas durante a validação ou a geração do QR code.
 */
#[AsDecorator('scheb_two_factor.security.totp_authenticator')]
final readonly class DecryptingTotpAuthenticator implements TotpAuthenticatorInterface
{
    public function __construct(
        private TotpAuthenticatorInterface $inner,
        private TotpSecretCipherInterface $cipher,
    ) {
    }

    public function checkCode(TwoFactorInterface $user, string $code): bool
    {
        return $this->inner->checkCode($this->decrypt($user), $code);
    }

    public function getQRContent(TwoFactorInterface $user): string
    {
        return $this->inner->getQRContent($this->decrypt($user));
    }

    public function generateSecret(): string
    {
        return $this->inner->generateSecret();
    }

    private function decrypt(TwoFactorInterface $user): TwoFactorInterface
    {
        $config = $user->getTotpAuthenticationConfiguration();
        if (null === $config) {
            return $user;
        }

        return new DecryptedTotpUser(
            $user->isTotpAuthenticationEnabled(),
            $user->getTotpAuthenticationUsername(),
            new TotpConfiguration($this->cipher->decrypt($config->getSecret()), $config->getAlgorithm(), $config->getPeriod(), $config->getDigits()),
        );
    }
}
