<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class LoginTest extends WebTestCase
{
    public function testSuccessfulLoginRedirectsToAdmin(): void
    {
        $client = static::createClient();
        $this->ensureLoginUser();

        $crawler = $client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Entrar')->form([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/admin');
        $client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    private function ensureLoginUser(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = AdminUserFactory::ensure($em, $hasher);
        // Only the test DB should be used; password is set here for the login assertion.
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $user->setIsActive(true);
        $em->flush();
    }
}
