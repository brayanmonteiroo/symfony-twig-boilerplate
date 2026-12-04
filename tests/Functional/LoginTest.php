<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Domain\RoleName;
use App\Identity\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class LoginTest extends WebTestCase
{
    public function testSuccessfulLoginRedirectsToAdmin(): void
    {
        $client = static::createClient();
        $this->ensureAdminUser();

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

    private function ensureAdminUser(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $existing = $em->getRepository(User::class)->findOneBy(['email' => 'admin@example.com']);
        if ($existing instanceof User) {
            $existing->setPassword($hasher->hashPassword($existing, 'password'));
            $existing->setIsActive(true);
            $em->flush();

            return;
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
        $user->setEmail('admin@example.com');
        $user->setName('Administrador');
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $user->setIsActive(true);
        $user->setIsVerified(true);
        $user->syncRoles([$role]);
        $em->persist($user);
        $em->flush();
    }
}
