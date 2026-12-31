<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Identity\Infrastructure\Security\TotpSecretCipher;
use PHPUnit\Framework\TestCase;

final class TotpSecretCipherTest extends TestCase
{
    public function testRoundTripWithRandomNonce(): void
    {
        $cipher = $this->cipher();
        $a = $cipher->encrypt('JBSWY3DPEHPK3PXP');
        $b = $cipher->encrypt('JBSWY3DPEHPK3PXP');

        self::assertNotSame($a, $b);
        self::assertTrue($cipher->isEncrypted($a));
        self::assertSame('JBSWY3DPEHPK3PXP', $cipher->decrypt($a));
    }

    public function testLegacyPlaintextIsReadable(): void
    {
        self::assertSame('JBSWY3DPEHPK3PXP', $this->cipher()->decrypt('JBSWY3DPEHPK3PXP'));
    }

    public function testWrongKeyFails(): void
    {
        $stored = $this->cipher()->encrypt('JBSWY3DPEHPK3PXP');
        $this->expectException(\RuntimeException::class);
        $this->cipher()->decrypt($stored);
    }

    public function testInvalidKeyIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TotpSecretCipher('curta');
    }

    private function cipher(): TotpSecretCipher
    {
        return new TotpSecretCipher(base64_encode(random_bytes(32)));
    }
}
