<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\EmailVerificationSignatureInterface;
use App\Identity\Domain\Exception\InvalidEmailVerification;
use Symfony\Component\HttpFoundation\Request;
use SymfonyCasts\Bundle\VerifyEmail\Exception\ExpiredSignatureException;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\WrongEmailVerifyException;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final readonly class VerifyEmailSignature implements EmailVerificationSignatureInterface
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
    ) {
    }

    public function validate(string $signedUrl, string $userId, string $email): void
    {
        try {
            $this->verifyEmailHelper->validateEmailConfirmationFromRequest(Request::create($signedUrl), $userId, $email);
        } catch (VerifyEmailExceptionInterface $e) {
            $message = match (true) {
                $e instanceof ExpiredSignatureException => 'Este link expirou. Solicite um novo.',
                $e instanceof WrongEmailVerifyException => 'Este link pertence a outro e-mail. Solicite um novo.',
                default => 'Este link é inválido. Solicite um novo.',
            };

            throw new InvalidEmailVerification($message, 0, $e);
        }
    }
}
