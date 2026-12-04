<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminIndexTest extends WebTestCase
{
    public function testAdminIndexesRenderForAdministrator(): void
    {
        $client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = AdminUserFactory::ensure($em, $hasher);
        $client->loginUser($user);

        foreach (['/admin', '/admin/users', '/admin/roles', '/admin/audits'] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful($path);
        }
    }
}
