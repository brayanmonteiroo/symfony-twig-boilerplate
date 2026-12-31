<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\Dto\RoleInput;
use App\AccessControl\Application\UseCase\CreateRole;
use App\AccessControl\Application\UseCase\DeleteRole;
use App\AccessControl\Application\UseCase\UpdateRole;
use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Exception\PrivilegeDenied;
use App\AccessControl\Domain\PermissionName;
use App\Identity\Application\ActorFactory;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\UseCase\CreateUser;
use App\Identity\Application\UseCase\DeleteUser;
use App\Identity\Application\UseCase\UpdateUser;
use App\Identity\Domain\Exception\AccountRuleViolation;
use App\Tests\Support\AppTestCase;
use Doctrine\DBAL\Connection;

final class PrivilegeTest extends AppTestCase
{
    public function testCannotGrantHigherRoles(): void
    {
        $manager = $this->createUser($this->roleWith(PermissionName::UsersCreate, PermissionName::UsersUpdate));
        $actor = ActorFactory::fromUser($manager);
        $adminRoleId = (int) $this->adminRole()->getId();
        $strongerId = (int) $this->roleWith(PermissionName::RolesDelete)->getId();

        $input = new UserInput();
        $input->name = 'X';
        $input->email = $this->unique().'@example.com';
        $input->plainPassword = 'password123';
        foreach ([$adminRoleId, $strongerId] as $roleId) {
            $input->userRoles = [$roleId];
            $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(CreateUser::class))($input, $actor));
        }

        $target = $this->createUser();
        $update = UserInput::fromUser($target);
        $update->userRoles = [$adminRoleId];
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(UpdateUser::class))($target, $update, $actor));

        $input->userRoles = [];
        self::assertNotNull(($this->service(CreateUser::class))($input, $actor)->getId());
    }

    public function testCannotManageStrongerUser(): void
    {
        $manager = $this->createUser($this->roleWith(PermissionName::UsersUpdate, PermissionName::UsersDelete));
        $admin = $this->admin();
        $actor = ActorFactory::fromUser($manager);

        $input = UserInput::fromUser($admin);
        $input->plainPassword = 'tomada-123';
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(UpdateUser::class))($admin, $input, $actor));
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(DeleteUser::class))($admin, $actor));

        $this->client->loginUser($manager);
        $this->client->request('GET', '/admin/users/'.$admin->getId().'/edit');
        self::assertResponseRedirects('/admin/users');
    }

    public function testCannotChangeOwnRolesOrDeactivateSelf(): void
    {
        $admin = $this->createUser($this->adminRole());
        $actor = ActorFactory::fromUser($admin);
        $update = $this->service(UpdateUser::class);

        $input = UserInput::fromUser($admin);
        $input->userRoles = [];
        $this->assertDenied(AccountRuleViolation::class, fn () => $update($admin, $input, $actor));

        $input = UserInput::fromUser($admin);
        $input->isActive = false;
        $this->assertDenied(AccountRuleViolation::class, fn () => $update($admin, $input, $actor));

        $input = UserInput::fromUser($admin);
        $input->plainPassword = 'outra-senha';
        $this->assertDenied(AccountRuleViolation::class, fn () => $update($admin, $input, $actor));
    }

    public function testRoleRules(): void
    {
        $role = $this->roleWith(PermissionName::RolesCreate, PermissionName::RolesUpdate, PermissionName::RolesDelete);
        $manager = $this->createUser($role);
        $actor = ActorFactory::fromUser($manager);
        $forbidden = $this->em()->getRepository(Permission::class)->findOneBy(['name' => PermissionName::UsersDelete->value]);
        self::assertNotNull($forbidden);

        $input = RoleInput::fromRole($role);
        $input->permissions[] = (int) $forbidden->getId();
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(UpdateRole::class))($role, $input, $actor));

        $new = new RoleInput();
        $new->name = $this->unique();
        $new->label = 'Novo';
        $new->permissions = [(int) $forbidden->getId()];
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(CreateRole::class))($new, $actor));

        $stronger = $this->roleWith(PermissionName::UsersDelete);
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(DeleteRole::class))($stronger, $actor));

        $adminRole = $this->adminRole();
        $admin = ActorFactory::fromUser($this->admin());
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(UpdateRole::class))($adminRole, RoleInput::fromRole($adminRole), $admin));
        $this->assertDenied(PrivilegeDenied::class, fn () => ($this->service(DeleteRole::class))($adminRole, $admin));

        $this->client->loginUser($manager);
        $this->client->request('GET', '/admin/roles/new');
        self::assertSelectorExists('input[name="role_form[permissions][]"]');
        self::assertSelectorNotExists('input[name="role_form[permissions][]"][value="'.$forbidden->getId().'"]');
    }

    public function testLastAdministratorIsProtected(): void
    {
        $role = $this->adminRole();
        $last = $this->createUser($role);
        $db = $this->service(Connection::class);
        $others = $db->fetchFirstColumn('SELECT u.id FROM users u JOIN user_roles ur ON ur.user_id = u.id WHERE ur.role_id = ? AND u.is_active AND u.id <> ?', [$role->getId(), $last->getId()]);
        $ids = implode(',', array_map('intval', $others)) ?: '0';
        $db->executeStatement("UPDATE users SET is_active = FALSE WHERE id IN ($ids)");

        try {
            $input = UserInput::fromUser($last);
            $input->isActive = false;
            $this->assertDenied(AccountRuleViolation::class, fn () => ($this->service(UpdateUser::class))($last, $input, Actor::system()));
            $this->assertDenied(AccountRuleViolation::class, fn () => ($this->service(DeleteUser::class))($last, Actor::system()));
            self::assertTrue($this->em()->isOpen());
        } finally {
            $db->executeStatement("UPDATE users SET is_active = TRUE WHERE id IN ($ids)");
        }
    }

    public function testUserUpdateIsAudited(): void
    {
        $role = $this->createRole();
        $target = $this->createUser();
        $before = $target->getEmail();
        $input = UserInput::fromUser($target);
        $input->email = $this->unique().'@example.com';
        $input->userRoles = [(int) $role->getId()];
        $input->isActive = false;
        $input->plainPassword = 'segredo-novo';

        ($this->service(UpdateUser::class))($target, $input, ActorFactory::fromUser($this->admin()));

        $payload = $this->lastAudit('update')->getPayload() ?? [];
        self::assertSame($before, $payload['email_before']);
        self::assertSame([], $payload['roles_before']);
        self::assertSame([$role->getName()], $payload['roles_after']);
        self::assertFalse($payload['active']);
        self::assertTrue($payload['password_reset']);
        self::assertStringNotContainsString('segredo-novo', (string) json_encode($payload));
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    private function assertDenied(string $exception, callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            self::assertInstanceOf($exception, $e, $e->getMessage());

            return;
        }
        self::fail(\sprintf('Esperava %s.', $exception));
    }
}
