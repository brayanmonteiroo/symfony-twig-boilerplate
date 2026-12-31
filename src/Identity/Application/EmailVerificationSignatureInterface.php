<?php

declare(strict_types=1);

namespace App\Identity\Application;

interface EmailVerificationSignatureInterface
{
    /**
     * @throws \App\Identity\Domain\Exception\InvalidEmailVerification
     */
    public function validate(string $signedUrl, string $userId, string $email): void;
}
