<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Identity\Domain\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Usuários de demonstração para stress de listagem/paginação.
 *
 * Carregar com: php bin/console doctrine:fixtures:load --group=demo --no-interaction
 */
final class DemoUsersFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public const int COUNT = 357;

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $prototype = new User();
        $passwordHash = $this->passwordHasher->hashPassword($prototype, 'password');

        for ($i = 1; $i <= self::COUNT; ++$i) {
            $user = new User();
            $user->setEmail(sprintf('demo.user.%03d@example.com', $i));
            $user->setName(sprintf('Usuário Demo %03d', $i));
            $user->setPassword($passwordHash);
            $user->setIsVerified(0 !== $i % 3);
            $user->setIsActive(0 !== $i % 7);
            $manager->persist($user);

            if (0 === $i % 50) {
                $manager->flush();
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [AppFixtures::class];
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }
}
