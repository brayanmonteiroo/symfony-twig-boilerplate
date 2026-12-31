<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\Audit\Domain\Entity\AuditLog;
use App\Identity\Application\Message\SendVerificationEmailMessage;
use App\Tests\Support\AppTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminCrudTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->loginUser($this->admin());
    }

    public function testUserLifecycle(): void
    {
        $role = $this->createRole();
        $name = $this->unique('crud');
        $email = $name.'@example.com';

        $this->submit('/admin/users/new', 'Salvar', [
            'user_form[name]' => $name,
            'user_form[email]' => strtoupper($email),
            'user_form[plainPassword]' => 'password123',
            'user_form[sendVerification]' => true,
        ], ['user_form[userRoles]' => (string) $role->getId()]);
        self::assertResponseRedirects('/admin/users');

        $user = $this->findUser($email);
        self::assertNotNull($user);
        $id = $user->getId();
        self::assertTrue($user->isActive());
        self::assertSame([$role->getName()], array_values(array_map(static fn (Role $r): string => $r->getName(), $user->getUserRoles()->toArray())));
        self::assertCount(1, $this->dispatched(SendVerificationEmailMessage::class));
        $this->assertAudited('create', 'User', $id);

        $this->submit("/admin/users/$id/edit", 'Salvar', ['user_form[name]' => $name.'_editado', 'user_form[isActive]' => false]);
        self::assertResponseRedirects('/admin/users');
        $user = $this->reloadUser($user);
        self::assertSame($name.'_editado', $user->getName());
        self::assertFalse($user->isActive());
        self::assertCount(1, $user->getUserRoles());
        self::assertTrue($this->service(UserPasswordHasherInterface::class)->isPasswordValid($user, 'password123'));
        $this->assertAudited('update', 'User', $id);

        $this->submitDelete('/admin/users?q='.$name, "/admin/users/$id");
        self::assertNull($this->findUser($email));
        $this->assertAudited('delete', 'User', $id);
    }

    public function testInvalidUserFormDoesNotChangeEntity(): void
    {
        $user = $this->createUser();
        $original = $user->getName();

        $this->submit('/admin/users/'.$user->getId().'/edit', 'Salvar', ['user_form[name]' => 'Outro', 'user_form[email]' => 'ADMIN@example.com']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form.form', 'Este e-mail já está em uso.');
        self::assertSame($original, $this->reloadUser($user)->getName());

        $this->submit('/admin/users/new', 'Salvar', ['user_form[name]' => '', 'user_form[email]' => '']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form.form', 'Informe a senha.');
        self::assertSelectorTextContains('form.form', 'Informe o nome.');
    }

    public function testCannotDeleteOwnAccount(): void
    {
        $admin = $this->admin();
        $this->submitDelete('/admin/users?q=admin@example.com', '/admin/users/'.$admin->getId());
        $this->client->followRedirect();

        self::assertSelectorTextContains('body', 'Você não pode excluir a própria conta.');
        self::assertNotNull($this->findUser('admin@example.com'));
    }

    public function testRoleLifecycle(): void
    {
        $permission = $this->em()->getRepository(Permission::class)->findOneBy(['name' => PermissionName::UsersView->value]);
        self::assertNotNull($permission);
        $name = $this->unique('crud');

        $this->submit('/admin/roles/new', 'Salvar', [
            'role_form[name]' => $name,
            'role_form[label]' => $name,
        ], ['role_form[permissions]' => (string) $permission->getId()]);
        self::assertResponseRedirects('/admin/roles');

        $role = $this->findRole($name);
        self::assertNotNull($role);
        $id = $role->getId();
        self::assertTrue($role->hasPermission(PermissionName::UsersView->value));
        $this->assertAudited('create', 'Role', $id);

        $this->submit('/admin/roles/new', 'Salvar', ['role_form[name]' => $name, 'role_form[label]' => 'Duplicado']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form.form', 'Este identificador já está em uso.');

        $this->submit("/admin/roles/$id/edit", 'Salvar', ['role_form[label]' => $name.' editado']);
        self::assertResponseRedirects('/admin/roles');
        $role = $this->findRole($name);
        self::assertNotNull($role);
        self::assertSame($name.' editado', $role->getLabel());
        self::assertCount(1, $role->getPermissions());

        $user = $this->createUser($role);
        $this->submitDelete('/admin/roles?q='.$name, "/admin/roles/$id");
        self::assertNotNull($this->findRole($name));

        $this->em()->remove($this->reloadUser($user));
        $this->em()->flush();
        $this->submitDelete('/admin/roles?q='.$name, "/admin/roles/$id");
        self::assertNull($this->findRole($name));
        $this->assertAudited('delete', 'Role', $id);
    }

    public function testDetailAndFilteredPagesRender(): void
    {
        $role = $this->createRole();
        $user = $this->createUser($role);

        foreach (['/admin/users/'.$user->getId(), '/admin/roles/'.$role->getId(), '/admin/users?q=inexistente-xyz', '/admin/roles?q=inexistente-xyz', '/admin/audits?q=inexistente-xyz'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testDetailPagesReuseTheFormInReadonlyMode(): void
    {
        $role = $this->roleWith(PermissionName::UsersView);
        $user = $this->createUser($role);

        foreach (['/admin/users/'.$user->getId(), '/admin/roles/'.$role->getId()] as $url) {
            $crawler = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertSelectorExists('form.form--readonly');
            self::assertCount(0, $crawler->filter('form.form input:not([disabled]), form.form button'));
            self::assertSelectorExists('a[href="'.$url.'/edit"]');
        }
        self::assertCount(1, $crawler->filter('input[name="role_form[permissions][]"]:checked'));
    }

    public function testPermissionsAreGroupedInSidebarOrder(): void
    {
        $crawler = $this->client->request('GET', '/admin/roles/new');

        self::assertSame(['Painel', 'Usuários', 'Papéis', 'Auditorias', 'Messenger', 'Template'], $crawler->filter('.choice-category legend')->each(static fn ($n): string => $n->text()));
        self::assertSame('Menu painel', $crawler->filter('.choice-category .choice-group .choice')->first()->text());
    }

    public function testUserWithoutPermissionIsForbidden(): void
    {
        $this->client->loginUser($this->createUser());
        $this->client->request('GET', '/admin/users/new');
        self::assertResponseStatusCodeSame(403);
    }

    private function findRole(string $name): ?Role
    {
        $this->em()->clear();

        return $this->em()->getRepository(Role::class)->findOneBy(['name' => $name]);
    }

    private function assertAudited(string $action, string $type, ?int $id): void
    {
        self::assertSame(1, $this->em()->getRepository(AuditLog::class)->count(['action' => $action, 'entityType' => $type, 'entityId' => (string) $id]));
    }
}
