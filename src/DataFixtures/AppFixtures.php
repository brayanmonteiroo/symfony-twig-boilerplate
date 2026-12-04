<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\AccessControl\Application\PermissionCatalog;
use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\RoleName;
use App\Identity\Domain\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly PermissionCatalog $permissionCatalog,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $permissionRepo = $manager->getRepository(Permission::class);
        $roleRepo = $manager->getRepository(Role::class);
        $userRepo = $manager->getRepository(User::class);

        $permissions = [];
        foreach ($this->permissionCatalog->all() as $permissionName) {
            $permission = $permissionRepo->findOneBy(['name' => $permissionName->value]);
            if (!$permission instanceof Permission) {
                $permission = new Permission($permissionName->value, $permissionName->label());
                $manager->persist($permission);
            } else {
                $permission->setLabel($permissionName->label());
            }

            $permissions[$permissionName->value] = $permission;
        }

        $manager->flush();

        $adminRole = $roleRepo->findOneBy(['name' => RoleName::Administrator->value]);
        if (!$adminRole instanceof Role) {
            $adminRole = new Role(RoleName::Administrator->value, RoleName::Administrator->label());
            $manager->persist($adminRole);
        } else {
            $adminRole->setLabel(RoleName::Administrator->label());
        }

        $adminRole->syncPermissions($permissions);
        $manager->flush();

        $adminUser = $userRepo->findOneBy(['email' => 'admin@example.com']);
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
