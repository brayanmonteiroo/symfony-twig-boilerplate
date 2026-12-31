<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;

final readonly class DecryptedTotpUser implements TwoFactorInterface
{
    public function __construct(
        private bool $enabled,
        private ?string $username,
        private TotpConfigurationInterface $configuration,
    ) {
    }

    public function isTotpAuthenticationEnabled(): bool
    {
        return $this->enabled;
    }

    public function getTotpAuthenticationUsername(): ?string
    {
        return $this->username;
    }

    public function getTotpAuthenticationConfiguration(): TotpConfigurationInterface
    {
        return $this->configuration;
    }
}
