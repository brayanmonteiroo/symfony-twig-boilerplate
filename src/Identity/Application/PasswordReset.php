<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Application\Message\RequestPasswordResetMessage;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidPasswordReset;
use Symfony\Component\Messenger\MessageBusInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

final readonly class PasswordReset
{
    public function __construct(
        private ResetPasswordHelperInterface $helper,
        private MessageBusInterface $bus,
    ) {
    }

    public function request(string $email): void
    {
        $this->bus->dispatch(new RequestPasswordResetMessage(strtolower(trim($email))));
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
