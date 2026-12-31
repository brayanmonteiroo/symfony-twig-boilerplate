<?php

declare(strict_types=1);

namespace App\Identity\Application\MessageHandler;

use App\Identity\Application\Message\RequestPasswordResetMessage;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\TooManyPasswordRequestsException;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

#[AsMessageHandler]
final readonly class RequestPasswordResetHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private ResetPasswordHelperInterface $resetPasswordHelper,
        private UrlGeneratorInterface $urlGenerator,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(RequestPasswordResetMessage $message): void
    {
        $user = $this->users->findOneByEmail($message->email);
        if (null === $user || !$user->isActive()) {
            return;
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (TooManyPasswordRequestsException) {
            return;
        }

        $token = $resetToken->getToken();
        $email = (new TemplatedEmail())
            ->to($user->getEmail())
            ->subject('Redefinição de senha')
            ->htmlTemplate('reset_password/email.html.twig')
            ->context([
                'resetUrl' => $this->urlGenerator->generate('app_reset_password', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
                'expiresAtMessageKey' => $resetToken->getExpirationMessageKey(),
                'expiresAtMessageData' => $resetToken->getExpirationMessageData(),
            ]);

        try {
            $this->mailer->send($email);
        } catch (\Throwable $e) {
            // Libera o throttle para que o retry consiga gerar outro token.
            $this->resetPasswordHelper->removeResetRequest($token);

            throw $e;
        }
    }
}
