<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Shared\Application\SafeStoragePath;

final class AvatarPath
{
    public const string PATTERN = '#^avatars/([1-9]\d{0,8})/([a-f0-9]{32})\.(jpg|png|webp)$#';

    /** @var array<string, string> */
    public const array MIME_BY_EXT = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public static function generate(int $userId, string $extension): string
    {
        if ($userId < 1 || $userId > 999_999_999 || !isset(self::MIME_BY_EXT[$extension])) {
            throw new \InvalidArgumentException('Caminho de storage inválido.');
        }

        $path = \sprintf('avatars/%d/%s.%s', $userId, bin2hex(random_bytes(16)), $extension);
        SafeStoragePath::assertSafe($path);

        return $path;
    }

    public static function isOwnedBy(?string $path, int $userId): bool
    {
        if (null === $path || !SafeStoragePath::isSafe($path)) {
            return false;
        }

        return 1 === preg_match(self::PATTERN, $path, $matches) && (int) $matches[1] === $userId;
    }

    public static function mimeType(string $path): ?string
    {
        if (1 !== preg_match(self::PATTERN, $path, $matches)) {
            return null;
        }

        return self::MIME_BY_EXT[$matches[3]];
    }

    public static function cacheBuster(?string $path): string
    {
        if (null === $path || 1 !== preg_match(self::PATTERN, $path, $matches)) {
            return '0';
        }

        return $matches[2];
    }
}
