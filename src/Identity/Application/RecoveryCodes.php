<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Domain\Entity\User;

final readonly class RecoveryCodes
{
    private const int COUNT = 10;
    private const string ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    /**
     * Substitui os códigos do usuário e devolve os novos em texto, para exibição única.
     *
     * @return list<string>
     */
    public function generate(User $user): array
    {
        $codes = [];
        for ($i = 0; $i < self::COUNT; ++$i) {
            $code = '';
            for ($j = 0; $j < 10; ++$j) {
                $code .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
            }
            $codes[] = substr($code, 0, 5).'-'.substr($code, 5);
        }
        $user->setRecoveryCodes(array_map($this->hash(...), $codes));

        return $codes;
    }

    public function isValid(User $user, #[\SensitiveParameter] string $code): bool
    {
        return $user->isTotpEnabled() && \in_array($this->hash($code), $user->getRecoveryCodes(), true);
    }

    public function consume(User $user, #[\SensitiveParameter] string $code): void
    {
        $user->setRecoveryCodes(array_values(array_diff($user->getRecoveryCodes(), [$this->hash($code)])));
    }

    private function hash(string $code): string
    {
        // Códigos aleatórios de alta entropia dispensam hash lento.
        return hash('sha256', (string) preg_replace('/[^a-z0-9]/', '', strtolower($code)));
    }
}
