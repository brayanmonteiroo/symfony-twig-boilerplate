<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Command;

use App\Identity\Application\TotpSecretCipherInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:identity:encrypt-totp-secrets', description: 'Cifra segredos TOTP gravados em texto puro.')]
final readonly class EncryptTotpSecretsCommand
{
    public function __construct(
        private Connection $connection,
        private TotpSecretCipherInterface $cipher,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        // Valida a chave mesmo sem registros a converter.
        $this->cipher->decrypt($this->cipher->encrypt('check'));

        $count = 0;
        foreach ($this->connection->iterateAssociative("SELECT id, totp_secret FROM users WHERE totp_secret IS NOT NULL AND totp_secret <> ''") as $row) {
            $stored = (string) $row['totp_secret'];
            if ($this->cipher->isEncrypted($stored)) {
                continue;
            }

            $count += (int) $this->connection->executeStatement(
                'UPDATE users SET totp_secret = ? WHERE id = ? AND totp_secret = ?',
                [$this->cipher->encrypt($stored), $row['id'], $stored],
            );
        }

        $io->success(\sprintf('%d segredo(s) TOTP cifrado(s).', $count));

        return Command::SUCCESS;
    }
}
