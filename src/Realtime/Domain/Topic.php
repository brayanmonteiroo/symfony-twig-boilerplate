<?php

declare(strict_types=1);

namespace App\Realtime\Domain;

/**
 * Nome lógico de um tópico, como "users/42".
 */
final readonly class Topic
{
    private const string PATTERN = '#^[a-z0-9][a-z0-9_-]*(/[A-Za-z0-9_-]+)*$#D';

    public function __construct(public string $name)
    {
        if (!self::isValid($name)) {
            throw new \InvalidArgumentException(\sprintf('Tópico inválido: "%s".', $name));
        }
    }

    public static function isValid(string $name): bool
    {
        return \strlen($name) <= 200 && 1 === preg_match(self::PATTERN, $name);
    }

    public static function user(int $userId): self
    {
        return new self('users/'.$userId);
    }
}
