<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\AccessControl\Application\UseCase\SyncPermissions;
use App\Identity\Domain\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly SyncPermissions $syncPermissions,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $adminRole = ($this->syncPermissions)();

        $adminUser = $manager->getRepository(User::class)->findOneBy(['email' => 'admin@example.com']);
        if (!$adminUser instanceof User) {
            $adminUser = new User();
            $adminUser->setEmail('admin@example.com');
            $adminUser->setName('Administrador');
            $adminUser->setPassword($this->passwordHasher->hashPassword($adminUser, 'password'));
            $manager->persist($adminUser);
        }

        $adminUser->setIsVerified(true);
        $adminUser->setIsActive(true);
        $adminUser->syncRoles([$adminRole]);

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['default', 'demo'];
    }
}
