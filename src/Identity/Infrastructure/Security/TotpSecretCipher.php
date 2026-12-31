<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\TotpSecretCipherInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class TotpSecretCipher implements TotpSecretCipherInterface
{
    public const string PREFIX = 'enc:v1:';

    private string $key;

    public function __construct(
        #[Autowire(env: 'TOTP_ENCRYPTION_KEY')]
        #[\SensitiveParameter]
        string $encodedKey,
    ) {
        $key = base64_decode($encodedKey, true);
        if (false === $key || \SODIUM_CRYPTO_SECRETBOX_KEYBYTES !== \strlen($key)) {
            throw new \InvalidArgumentException('TOTP_ENCRYPTION_KEY deve conter 32 bytes em base64. Gere com: openssl rand -base64 32');
        }

        $this->key = $key;
    }

    public function encrypt(#[\SensitiveParameter] string $secret): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return self::PREFIX.base64_encode($nonce.sodium_crypto_secretbox($secret, $nonce, $this->key));
    }

    public function decrypt(string $stored): string
    {
        if (!$this->isEncrypted($stored)) {
            // Valor legado, até a execução de app:identity:encrypt-totp-secrets.
            return $stored;
        }

        $payload = base64_decode(substr($stored, \strlen(self::PREFIX)), true);
        if (false === $payload || \strlen($payload) <= \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + \SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            throw new \RuntimeException('Segredo TOTP armazenado em formato inválido.');
        }

        $secret = sodium_crypto_secretbox_open(
            substr($payload, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($payload, 0, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $this->key,
        );
        if (false === $secret) {
            throw new \RuntimeException('Não foi possível decifrar o segredo TOTP. Verifique TOTP_ENCRYPTION_KEY.');
        }

        return $secret;
    }

    public function isEncrypted(string $stored): bool
    {
        return str_starts_with($stored, self::PREFIX);
    }
}
