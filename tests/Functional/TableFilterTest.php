<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\Audit\Domain\Entity\AuditLog;
use App\Identity\Domain\Entity\User;
use App\Tests\Support\AppTestCase;

final class TableFilterTest extends AppTestCase
{
    public function testUsersFilterByStatusVerificationAndRole(): void
    {
        $this->client->loginUser($this->admin());
        $prefix = $this->unique('filu');
        $role = new Role($prefix.'-role', $prefix.' Papel');
        $this->em()->persist($role);

        $active = $this->makeUser($prefix.'-ativo', true, true, $role);
        $pending = $this->makeUser($prefix.'-pendente', true, false);
        $inactive = $this->makeUser($prefix.'-inativo', false, true);
        $this->em()->flush();

        self::assertSame([$active->getName()], $this->columnTexts('/admin/users?q='.$prefix.'&active=1&verified=1', 'Nome'));
        self::assertSame([$pending->getName()], $this->columnTexts('/admin/users?q='.$prefix.'&verified=0', 'Nome'));
        self::assertSame([$inactive->getName()], $this->columnTexts('/admin/users?q='.$prefix.'&active=0', 'Nome'));
        self::assertSame([$active->getName()], $this->columnTexts('/admin/users?q='.$prefix.'&role='.$role->getId(), 'Nome'));

        $page = $this->client->request('GET', '/admin/users?role='.$role->getId());
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Limpar', $page->filter('.filters')->text());
        self::assertSelectorExists('select[aria-label="Papel"]');
        self::assertSelectorExists('select[aria-label="Verificação"]');
    }

    public function testRolesFilterByIdentifierAndPermission(): void
    {
        $this->client->loginUser($this->admin());
        $prefix = $this->unique('filr');
        $permission = $this->em()->getRepository(Permission::class)->findOneBy(['name' => PermissionName::UsersView->value]);
        self::assertInstanceOf(Permission::class, $permission);

        $withPermission = new Role($prefix.'-editor', $prefix.' Editor');
        $withPermission->syncPermissions([$permission]);
        $withoutPermission = new Role($prefix.'-viewer', $prefix.' Viewer');
        $this->em()->persist($withPermission);
        $this->em()->persist($withoutPermission);
        $this->em()->flush();

        self::assertSame([$prefix.' Editor'], $this->columnTexts('/admin/roles?q='.$prefix.'&identifier='.$prefix.'-editor', 'Rótulo'));
        self::assertSame([$prefix.' Editor'], $this->columnTexts('/admin/roles?q='.$prefix.'&permission='.$permission->getId(), 'Rótulo'));

        $page = $this->client->request('GET', '/admin/roles?identifier='.$prefix);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Limpar', $page->filter('.filters')->text());
        self::assertSelectorExists('select[aria-label="Permissão"]');
    }

    public function testAuditsFilterByActorAndEntity(): void
    {
        $this->client->loginUser($this->admin());
        $prefix = $this->unique('fila');
        $firstActor = $prefix.'-ana@example.com';
        $secondActor = $prefix.'-bruno@example.com';
        $this->em()->persist(new AuditLog('create', $prefix.'User', '1', $firstActor));
        $this->em()->persist(new AuditLog('update', $prefix.'Role', '2', $secondActor));
        $this->em()->flush();

        self::assertSame([$prefix.'User #1'], $this->columnTexts('/admin/audits?actor='.rawurlencode($firstActor), 'Entidade'));
        self::assertSame([$prefix.'Role #2'], $this->columnTexts('/admin/audits?q='.$prefix.'&entity='.$prefix.'Role', 'Entidade'));

        $page = $this->client->request('GET', '/admin/audits?actor='.$prefix);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Limpar', $page->filter('.filters')->text());
        self::assertSelectorExists('select[aria-label="Entidade"]');
        self::assertSelectorExists('input[placeholder="Ator"]');
    }

    public function testAuditPayloadOpensInModalWithPrettyJson(): void
    {
        $this->client->loginUser($this->admin());
        $prefix = $this->unique('filp');
        $log = new AuditLog('update', $prefix.'User', '9', $prefix.'@example.com', ['scope' => 'profile', 'avatar' => 'updated']);
        $this->em()->persist($log);
        $this->em()->flush();

        $page = $this->client->request('GET', '/admin/audits?q='.$prefix);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-dialog-open="audit-payload-'.$log->getId().'"]');
        self::assertSelectorExists('#audit-payload-'.$log->getId().' .code');
        self::assertStringContainsString('"scope": "profile"', $page->filter('#audit-payload-'.$log->getId().' code')->text());
        self::assertStringContainsString('"avatar": "updated"', $page->filter('#audit-payload-'.$log->getId().' code')->text());
        self::assertStringContainsString('update · '.$prefix.'User #9', $page->filter('#audit-payload-'.$log->getId().' .dialog__description')->text());
        self::assertStringNotContainsString('{"scope":"profile"', $page->filter('td[data-label="Payload"]')->text());
    }

    /**
     * @return list<string>
     */
    private function columnTexts(string $url, string $label): array
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $crawler->filter('td[data-label="'.$label.'"]')->each(
            static fn ($node): string => trim($node->text()),
        );
    }

    private function makeUser(string $name, bool $active, bool $verified, ?Role $role = null): User
    {
        $user = (new User())->setEmail($name.'@example.com')->setName($name);
        $user->setPassword($this->admin()->getPassword());
        $user->setIsActive($active);
        $user->setIsVerified($verified);
        if (null !== $role) {
            $user->addRole($role);
        }
        $this->em()->persist($user);

        return $user;
    }
}
