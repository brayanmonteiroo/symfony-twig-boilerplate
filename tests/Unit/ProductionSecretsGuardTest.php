<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Shared\Infrastructure\Security\ProductionSecretsGuard;
use PHPUnit\Framework\TestCase;

final class ProductionSecretsGuardTest extends TestCase
{
    public function testAcceptsStrongSecrets(): void
    {
        (new ProductionSecretsGuard('prod', bin2hex(random_bytes(32)), base64_encode(random_bytes(32))))->check();
        (new ProductionSecretsGuard('dev', '', ''))->check();
        $this->addToAssertionCount(1);
    }

    public function testRejectsMissingSecret(): void
    {
        $this->expectExceptionMessage('APP_SECRET');
        (new ProductionSecretsGuard('prod', '', base64_encode(random_bytes(32))))->check();
    }

    public function testRejectsDevelopmentSecrets(): void
    {
        $env = (string) file_get_contents(\dirname(__DIR__, 2).'/.env.dev');
        preg_match('/^APP_SECRET=(.+)$/m', $env, $secret);
        preg_match('/^TOTP_ENCRYPTION_KEY=(.+)$/m', $env, $key);

        foreach ([[$secret[1] ?? '', base64_encode(random_bytes(32))], [bin2hex(random_bytes(32)), $key[1] ?? '']] as [$s, $k]) {
            try {
                (new ProductionSecretsGuard('prod', $s, $k))->check();
                self::fail('Segredo de desenvolvimento aceito.');
            } catch (\RuntimeException $e) {
                self::assertStringContainsString('desenvolvimento', $e->getMessage());
            }
        }
    }

    public function testRejectsSharedMercureKeys(): void
    {
        $key = bin2hex(random_bytes(32));
        $this->expectExceptionMessage('diferentes');
        (new ProductionSecretsGuard('prod', bin2hex(random_bytes(32)), base64_encode(random_bytes(32)), true, $key, $key))->check();
    }
}
