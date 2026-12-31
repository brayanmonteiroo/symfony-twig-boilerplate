<?php

declare(strict_types=1);

namespace App\Shared\Application;

/**
 * Recusa caminhos que poderiam sair da raiz do storage.
 */
final class SafeStoragePath
{
    public static function isSafe(string $path): bool
    {
        if ('' === $path || strlen($path) > 255) {
            return false;
        }

        if (str_contains($path, "\0") || str_contains($path, '\\') || str_contains($path, '://')) {
            return false;
        }

        if (str_starts_with($path, '/') || str_contains($path, '//')) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ('' === $segment || '.' === $segment || '..' === $segment) {
                return false;
            }
        }

        return 1 === preg_match('/^[A-Za-z0-9._\/-]+$/', $path);
    }

    public static function assertSafe(string $path): void
    {
        if (!self::isSafe($path)) {
            throw new \InvalidArgumentException('Caminho de storage inválido.');
        }
    }
}
