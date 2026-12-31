<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Domain\RoleName;
use App\Identity\Application\TotpSecretCipherInterface;
use App\Tests\Support\AppTestCase;

final class CommandsTest extends AppTestCase
{
    public function testSyncPermissionsIsIdempotent(): void
    {
        $this->command('app:permissions:sync')->run();
        self::assertSame(0, $this->command('app:permissions:sync')->run()->statusCode);

        $this->em()->clear();
        $role = $this->em()->getRepository(Role::class)->findOneBy(['name' => RoleName::Administrator->value]);
        self::assertNotNull($role);
        self::assertCount(\count(PermissionName::cases()), $role->getPermissions());
    }

    public function testCreateAdmin(): void
    {
        $this->command('app:permissions:sync')->run();
        $email = $this->unique('admin').'@example.com';

        $invalid = $this->command('app:admin:create')->run(['email' => $email, 'name' => 'Admin'], ['curta'], true);
        self::assertSame(1, $invalid->statusCode);

        $result = $this->command('app:admin:create')->run(['email' => $email, 'name' => 'Admin'], ['senha-forte-123'], true);
        self::assertSame(0, $result->statusCode, $result->getDisplay());

        $user = $this->findUser($email);
        self::assertNotNull($user);
        self::assertTrue($user->hasPermission(PermissionName::UsersCreate->value));
    }

    public function testEncryptLegacyTotpSecrets(): void
    {
        $user = $this->createUser()->setTotpSecret('JBSWY3DPEHPK3PXP');
        $this->em()->flush();

        self::assertSame(0, $this->command('app:identity:encrypt-totp-secrets')->run()->statusCode);
        $stored = (string) $this->reloadUser($user)->getTotpSecret();
        $cipher = $this->service(TotpSecretCipherInterface::class);
        self::assertTrue($cipher->isEncrypted($stored));
        self::assertSame('JBSWY3DPEHPK3PXP', $cipher->decrypt($stored));

        $this->command('app:identity:encrypt-totp-secrets')->run();
        self::assertSame($stored, $this->reloadUser($user)->getTotpSecret());
    }
}
