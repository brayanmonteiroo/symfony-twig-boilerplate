<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Application\Message\RequestPasswordResetMessage;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidPasswordReset;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

final readonly class PasswordReset
{
    public function __construct(
        private ResetPasswordHelperInterface $helper,
        private MessageBusInterface $bus,
        #[Target('password_reset')]
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    /**
     * @return bool false quando o limite de pedidos foi atingido
     */
    public function request(string $email, string $clientIp = 'unknown'): bool
    {
        if (!$this->limiter->create(hash('xxh128', $clientIp))->consume()->isAccepted()) {
            return false;
        }

        $this->bus->dispatch(new RequestPasswordResetMessage(strtolower(trim($email))));

        return true;
    }

    /**
     * Dados de expiração exibidos na confirmação, iguais para qualquer e-mail.
     */
    public function expirationInfo(): ResetPasswordToken
    {
        return $this->helper->generateFakeResetToken();
    }

    /**
     * @throws InvalidPasswordReset
     */
    public function validate(#[\SensitiveParameter] string $token): User
    {
        try {
            $user = $this->helper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            throw new InvalidPasswordReset($e->getReason(), 0, $e);
        }

        if (!$user instanceof User) {
            throw new \LogicException('Usuário inesperado no token de redefinição.');
        }

        return $user;
    }

    public function consume(#[\SensitiveParameter] string $token): void
    {
        try {
            $this->helper->removeResetRequest($token);
        } catch (ResetPasswordExceptionInterface $e) {
            throw new InvalidPasswordReset($e->getReason(), 0, $e);
        }
    }
}
