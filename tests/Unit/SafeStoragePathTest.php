<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Shared\Application\SafeStoragePath;
use PHPUnit\Framework\TestCase;

final class SafeStoragePathTest extends TestCase
{
    public function testAcceptsRelativePaths(): void
    {
        self::assertTrue(SafeStoragePath::isSafe('avatars/12/aabbccddeeff00112233445566778899.jpg'));
        self::assertTrue(SafeStoragePath::isSafe('.health/abcd1234'));
    }

    public function testRejectsTraversalAndWrappers(): void
    {
        foreach (['../etc/passwd', '/etc/passwd', 'avatars/../secret', 'php://filter', "avatars/1/a\0.jpg", 'avatars\\1\\a.jpg', 'avatars//1/a.jpg', ''] as $path) {
            self::assertFalse(SafeStoragePath::isSafe($path), $path);
        }
    }
}
