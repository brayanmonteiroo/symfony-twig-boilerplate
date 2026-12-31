<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Application\Message\SendEmailChangedNoticeMessage;
use App\Identity\Application\Message\SendEmailChangeMessage;
use App\Identity\Application\Message\SendVerificationEmailMessage;
use App\Identity\Domain\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DeduplicateStamp;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final readonly class EmailVerifier
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private EmailVerificationSignatureInterface $signature,
        private MailerInterface $mailer,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * Enfileira o envio. Pode ser chamado dentro da transação.
     */
    public function queueVerification(User $user): void
    {
        $userId = (int) $user->getId();
        $this->bus->dispatch(new SendVerificationEmailMessage($userId), [
            new DeduplicateStamp('identity.verification_email.'.$userId),
        ]);
    }

    public function validate(string $signedUrl, User $user): void
    {
        $this->signature->validate($signedUrl, (string) $user->getId(), $user->getEmail());
    }

    public function sendVerificationToUser(User $user): void
    {
        $signature = $this->verifyEmailHelper->generateSignature(
            'app_verify_email',
            (string) $user->getId(),
            $user->getEmail(),
            ['id' => $user->getId()],
        );

        $this->mailer->send((new TemplatedEmail())
            ->to($user->getEmail())
            ->subject('Confirme seu e-mail')
            ->htmlTemplate('email/confirmation_email.html.twig')
            ->context([
                'signedUrl' => $signature->getSignedUrl(),
                'expiresAtMessageKey' => $signature->getExpirationMessageKey(),
                'expiresAtMessageData' => $signature->getExpirationMessageData(),
            ]));
    }

    public function queueEmailChange(User $user): void
    {
        $this->bus->dispatch(new SendEmailChangeMessage((int) $user->getId()));
    }

    public function validateEmailChange(string $signedUrl, User $user): void
    {
        $this->signature->validate($signedUrl, 'change:'.$user->getId(), (string) $user->getPendingEmail());
    }

    public function sendEmailChange(User $user): void
    {
        $email = (string) $user->getPendingEmail();
        $signature = $this->verifyEmailHelper->generateSignature('app_confirm_email_change', 'change:'.$user->getId(), $email, ['id' => $user->getId()]);

        $this->mailer->send((new TemplatedEmail())
            ->to($email)
            ->subject('Confirme seu novo e-mail')
            ->htmlTemplate('email/confirmation_email.html.twig')
            ->context([
                'signedUrl' => $signature->getSignedUrl(),
                'expiresAtMessageKey' => $signature->getExpirationMessageKey(),
                'expiresAtMessageData' => $signature->getExpirationMessageData(),
            ]));
    }

    public function notifyEmailChanged(string $previousEmail): void
    {
        $this->mailer->send((new TemplatedEmail())
            ->to($previousEmail)
            ->subject('O e-mail da sua conta foi alterado')
            ->htmlTemplate('email/email_changed.html.twig'));
    }

    public function queueEmailChangedNotice(string $previousEmail): void
    {
        $this->bus->dispatch(new SendEmailChangedNoticeMessage($previousEmail));
    }
}
