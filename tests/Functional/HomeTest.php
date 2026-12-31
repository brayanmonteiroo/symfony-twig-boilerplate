<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\AppTestCase;

final class HomeTest extends AppTestCase
{
    public function testHomeHasHeaderContentAndFooter(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('header a[href="/login"]');
        self::assertSelectorExists('header a[href="/health"]');
        self::assertSelectorExists('header [data-action="theme#toggle"]');
        self::assertSelectorTextContains('main h1', 'Admin Twig');
        self::assertSelectorTextContains('footer', 'Todos os direitos reservados');
        self::assertSelectorExists('link[rel="preload"][as="font"]');
        self::assertSelectorNotExists('link[href^="http"], script[src^="http"]');
    }

    public function testAuthenticatedUserSeesDashboardLink(): void
    {
        $this->client->loginUser($this->admin());
        $this->client->request('GET', '/');

        self::assertSelectorExists('header a[href="/admin"]');
    }
}
