<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\AccessControl\Domain\Entity\Role;
use App\Audit\Domain\Entity\AuditLog;
use App\Identity\Domain\Entity\User;
use App\Tests\Support\AppTestCase;

final class TableSortTest extends AppTestCase
{
    public function testUsersCanBeSortedByEmailAndIgnoreUnknownColumns(): void
    {
        $this->client->loginUser($this->admin());
        $prefix = $this->unique('sortu');
        $this->persistUser($prefix.'-zeta', $prefix.'-a@example.com');
        $this->persistUser($prefix.'-alpha', $prefix.'-z@example.com');

        $emails = $this->columnTexts('/admin/users?q='.$prefix.'&sort=email&direction=asc', 'E-mail');
        self::assertSame([$prefix.'-a@example.com', $prefix.'-z@example.com'], $emails);

        $emails = $this->columnTexts('/admin/users?q='.$prefix.'&sort=email&direction=desc', 'E-mail');
        self::assertSame([$prefix.'-z@example.com', $prefix.'-a@example.com'], $emails);

        $names = $this->columnTexts('/admin/users?q='.$prefix.'&sort=password&direction=desc', 'Nome');
        self::assertSame([$prefix.'-alpha', $prefix.'-zeta'], $names);

        $this->client->request('GET', '/admin/users?q='.$prefix.'&sort=roles&direction=asc');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/users?q='.$prefix.'&sort=active&direction=desc');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/users');
        self::assertSelectorExists('button.table-sort[data-live-column-param="name"]');
        self::assertSelectorExists('th[aria-sort="ascending"] .table-sort__icons.is-asc');
        self::assertSelectorExists('.table--cols-users');
        self::assertSelectorTextNotContains('.filters', 'Limpar');

        $this->client->request('GET', '/admin/users?sort=email&direction=desc');
        self::assertSelectorExists('th[aria-sort="descending"] .table-sort__icons.is-desc');

        $sorted = $this->client->request('GET', '/admin/users?sort=email&direction=desc');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Limpar', $sorted->filter('.filters')->text());

        $filtered = $this->client->request('GET', '/admin/users?q='.$prefix);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Limpar', $filtered->filter('.filters')->text());
    }

    public function testRolesAndAuditsSortByTheirOwnColumns(): void
    {
        $this->client->loginUser($this->admin());
        $prefix = $this->unique('sortr');
        $this->persistRole($prefix.'-b', $prefix.' Beta');
        $this->persistRole($prefix.'-a', $prefix.' Alpha');

        $labels = $this->columnTexts('/admin/roles?q='.$prefix.'&sort=label&direction=desc', 'Rótulo');
        self::assertSame([$prefix.' Beta', $prefix.' Alpha'], $labels);

        $names = $this->columnTexts('/admin/roles?q='.$prefix.'&sort=name&direction=asc', 'Identificador');
        self::assertSame([$prefix.'-a', $prefix.'-b'], $names);

        $this->client->request('GET', '/admin/roles?q='.$prefix.'&sort=permissions&direction=desc');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/roles');
        self::assertSelectorTextNotContains('.filters', 'Limpar');
        $sortedRoles = $this->client->request('GET', '/admin/roles?sort=name&direction=desc');
        self::assertStringContainsString('Limpar', $sortedRoles->filter('.filters')->text());

        $actor = $prefix.'@example.com';
        $this->em()->persist(new AuditLog('update', $prefix.'User', '2', $actor));
        $this->em()->persist(new AuditLog('create', $prefix.'User', '1', $actor));
        $this->em()->flush();

        $actions = $this->columnTexts('/admin/audits?q='.$prefix.'&sort=action&direction=asc', 'Ação');
        self::assertSame(['create', 'update'], $actions);

        $this->client->request('GET', '/admin/audits');
        self::assertSelectorTextNotContains('.filters', 'Limpar');
        $sortedAudits = $this->client->request('GET', '/admin/audits?sort=action&direction=asc');
        self::assertStringContainsString('Limpar', $sortedAudits->filter('.filters')->text());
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

    private function persistUser(string $name, string $email): void
    {
        $user = (new User())->setEmail($email)->setName($name);
        $user->setPassword($this->admin()->getPassword());
        $this->em()->persist($user);
        $this->em()->flush();
    }

    private function persistRole(string $name, string $label): void
    {
        $this->em()->persist(new Role($name, $label));
        $this->em()->flush();
    }
}
