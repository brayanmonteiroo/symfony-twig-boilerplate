<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\AppTestCase;
use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;

final class ErrorPageTest extends AppTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient(['debug' => false]);
        $this->client->disableReboot();
        $this->service(Connection::class)->executeStatement('DELETE FROM messenger_messages');
        foreach (['cache.rate_limiter', 'cache.two_factor'] as $id) {
            $pool = static::getContainer()->get($id);
            self::assertInstanceOf(CacheItemPoolInterface::class, $pool);
            $pool->clear();
        }
    }

    public function testPublicNotFoundUsesPublicLayout(): void
    {
        $this->client->loginUser($this->admin());
        $this->client->request('GET', '/rota-inexistente-publica');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorExists('.public-shell');
        self::assertSelectorNotExists('.admin-shell');
        self::assertSelectorTextContains('h2', 'Página não encontrada');
        self::assertSelectorTextContains('.error-page__code', '404');
    }

    public function testAdminNotFoundUsesAdminShell(): void
    {
        $this->client->loginUser($this->admin());
        $this->client->request('GET', '/admin/users/999999999');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorExists('.admin-shell');
        self::assertSelectorExists('#admin-sidebar');
        self::assertSelectorTextContains('h2', 'Página não encontrada');
    }

    public function testAdminForbiddenUsesAdminShell(): void
    {
        $this->client->loginUser($this->createUser());
        $this->client->request('GET', '/admin/users/new');

        self::assertResponseStatusCodeSame(403);
        self::assertSelectorExists('.admin-shell');
        self::assertSelectorExists('#admin-sidebar');
        self::assertSelectorTextContains('h2', 'Acesso negado');
    }

    public function testResetWithoutTokenUsesGuestLayout(): void
    {
        $this->client->request('GET', '/reset-password/reset');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorExists('.guest-shell');
        self::assertSelectorNotExists('.admin-shell');
        self::assertSelectorTextContains('h2', 'Página não encontrada');
        self::assertSelectorExists('a[href="/login"]');
    }
}
