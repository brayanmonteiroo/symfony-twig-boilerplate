<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\RoleName;
use App\Identity\Domain\Entity\User;
use App\Identity\Infrastructure\Persistence\UserRepository;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\DataCollector\DataCollectorInterface;
use Symfony\Component\HttpKernel\Profiler\Profile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UsersListQueryTest extends WebTestCase
{
    public function testSearchPaginatedInitializesRolesWithoutLazyLoad(): void
    {
        self::bootKernel();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        /** @var UserRepository $users */
        $users = static::getContainer()->get(UserRepository::class);

        AdminUserFactory::ensure($em, $hasher);
        $role = $em->getRepository(Role::class)->findOneBy(['name' => RoleName::Administrator->value]);
        self::assertInstanceOf(Role::class, $role);
        $this->seedUsersWithRole($em, $hasher, $role, 8);

        $em->clear();

        $result = $users->searchPaginated(null, null, 1, 15);
        self::assertNotEmpty($result->items);

        foreach ($result->items as $user) {
            $roles = $user->getUserRoles();
            if ($roles instanceof PersistentCollection) {
                self::assertTrue(
                    $roles->isInitialized(),
                    'user.roles deve vir hidratado via fetch-join (anti-N+1).',
                );
            }
            // Acesso deliberado: se não estiver inicializado, Doctrine faria query aqui.
            iterator_to_array($roles);
        }
    }

    public function testUsersIndexQueryCountDoesNotGrowPerRow(): void
    {
        $client = static::createClient();
        $client->enableProfiler();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $admin = AdminUserFactory::ensure($em, $hasher);
        $role = $em->getRepository(Role::class)->findOneBy(['name' => RoleName::Administrator->value]);
        self::assertInstanceOf(Role::class, $role);

        $this->seedUsersWithRole($em, $hasher, $role, 3);
        $client->loginUser($admin);
        $fewQueries = $this->countQueriesOnUsersIndex($client);

        $this->seedUsersWithRole($em, $hasher, $role, 20);
        $client->loginUser($admin);
        $fullPageQueries = $this->countQueriesOnUsersIndex($client);

        self::assertLessThanOrEqual(
            $fewQueries + 3,
            $fullPageQueries,
            \sprintf(
                'Possível N+1 na listagem de usuários: %d queries com poucos itens vs %d com página cheia.',
                $fewQueries,
                $fullPageQueries,
            ),
        );
        self::assertLessThan(
            40,
            $fullPageQueries,
            'Listagem /admin/users com página cheia não deveria explodir queries.',
        );
    }

    public function testQueryCountDoesNotGrowWithRolesOfLoggedUser(): void
    {
        $client = static::createClient();
        $client->enableProfiler();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $admin = AdminUserFactory::ensure($em, $hasher);
        $hash = $admin->getPassword();

        $counts = [];
        // A primeira volta aquece o cliente e é descartada.
        foreach ([1, 1, 5] as $roleCount) {
            /** @var EntityManagerInterface $em */
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $permissions = $em->getRepository(Permission::class)->findAll();
            $suffix = bin2hex(random_bytes(4));
            $user = (new User())->setEmail("roles.$suffix@example.com")->setName('Roles')->setPassword($hash);
            for ($i = 0; $i < $roleCount; ++$i) {
                $role = (new Role("r{$suffix}_$i", 'R'))->syncPermissions($permissions);
                $em->persist($role);
                $user->addRole($role);
            }
            $em->persist($user);
            $em->flush();

            $em->clear();
            $client->loginUser($user);
            $counts[] = $this->countQueriesOnUsersIndex($client);
        }

        self::assertSame($counts[1], $counts[2]);
    }

    private function countQueriesOnUsersIndex(KernelBrowser $client): int
    {
        $client->request('GET', '/admin/users');
        self::assertResponseIsSuccessful();

        $profile = $client->getProfile();
        self::assertInstanceOf(Profile::class, $profile);

        $collector = $profile->getCollector('db');
        self::assertInstanceOf(DataCollectorInterface::class, $collector);
        self::assertTrue(method_exists($collector, 'getQueryCount'));

        return $collector->getQueryCount();
    }

    private function seedUsersWithRole(
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        Role $role,
        int $count,
    ): void {
        $passwordHash = null;
        $suffix = bin2hex(random_bytes(3));

        for ($i = 1; $i <= $count; ++$i) {
            $user = new User();
            $user->setEmail(\sprintf('n1.user.%s.%03d@example.com', $suffix, $i));
            $user->setName(\sprintf('N1 User %s %03d', $suffix, $i));
            if (null === $passwordHash) {
                $passwordHash = $hasher->hashPassword($user, 'password');
            }
            $user->setPassword($passwordHash);
            $user->setIsActive(true);
            $user->setIsVerified(true);
            $user->syncRoles([$role]);
            $em->persist($user);
        }

        $em->flush();
    }
}
