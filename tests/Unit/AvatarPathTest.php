<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Identity\Application\AvatarPath;
use PHPUnit\Framework\TestCase;

final class AvatarPathTest extends TestCase
{
    public function testGeneratedPathBelongsToUser(): void
    {
        $path = AvatarPath::generate(12, 'png');

        self::assertTrue(AvatarPath::isOwnedBy($path, 12));
        self::assertFalse(AvatarPath::isOwnedBy($path, 13));
        self::assertSame('image/png', AvatarPath::mimeType($path));
    }

    public function testRejectsTamperedPaths(): void
    {
        self::assertFalse(AvatarPath::isOwnedBy('../etc/passwd', 1));
        self::assertFalse(AvatarPath::isOwnedBy('/var/storage/default/avatars/1/aabbccddeeff00112233445566778899.jpg', 1));
        self::assertFalse(AvatarPath::isOwnedBy('invoices/1/aabbccddeeff00112233445566778899.jpg', 1));
        self::assertFalse(AvatarPath::isOwnedBy('avatars/1/not-a-hash.jpg', 1));
        self::assertNull(AvatarPath::mimeType('avatars/1/aabbccddeeff00112233445566778899.svg'));
    }
}
