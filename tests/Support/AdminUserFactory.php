<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Domain\RoleName;
use App\Identity\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminUserFactory
{
    /**
     * Ensures an administrator exists without resetting an existing password.
     */
    public static function ensure(
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        string $email = 'admin@example.com',
        string $password = 'password',
    ): User {
        $existing = $em->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existing instanceof User) {
            self::syncPermissions($em);
            if (!$existing->isActive()) {
                $existing->setIsActive(true);
                $em->flush();
            }

            return $existing;
        }

        $permissions = [];
        foreach (PermissionName::cases() as $permissionName) {
            $permission = $em->getRepository(Permission::class)->findOneBy(['name' => $permissionName->value]);
            if (!$permission instanceof Permission) {
                $permission = new Permission($permissionName->value, $permissionName->label());
                $em->persist($permission);
            }
            $permissions[] = $permission;
        }

        $role = $em->getRepository(Role::class)->findOneBy(['name' => RoleName::Administrator->value]);
        if (!$role instanceof Role) {
            $role = new Role(RoleName::Administrator->value, RoleName::Administrator->label());
            $em->persist($role);
        }
        $role->syncPermissions($permissions);

        $user = new User();
        $user->setEmail($email);
        $user->setName('Administrador');
        $user->setPassword($hasher->hashPassword($user, $password));
        $user->setIsActive(true);
        $user->setIsVerified(true);
        $user->syncRoles([$role]);
        $em->persist($user);
        $em->flush();

        return $user;
    }

    private static function syncPermissions(EntityManagerInterface $em): void
    {
        $role = $em->getRepository(Role::class)->findOneBy(['name' => RoleName::Administrator->value]);
        if (!$role instanceof Role) {
            return;
        }
        foreach (PermissionName::cases() as $permissionName) {
            $permission = $em->getRepository(Permission::class)->findOneBy(['name' => $permissionName->value]);
            if (!$permission instanceof Permission) {
                $permission = new Permission($permissionName->value, $permissionName->label());
                $em->persist($permission);
            }
            $role->addPermission($permission);
        }
        $em->flush();
    }
}
