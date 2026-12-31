<?php

declare(strict_types=1);

namespace App\Identity\Application;

interface TotpSecretCipherInterface
{
    public function encrypt(#[\SensitiveParameter] string $secret): string;

    public function decrypt(string $stored): string;

    public function isEncrypted(string $stored): bool;
}
