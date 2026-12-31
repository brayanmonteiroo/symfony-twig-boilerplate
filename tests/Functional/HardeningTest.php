<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\AccessControl\Domain\PermissionName;
use App\Identity\Infrastructure\Persistence\UserRepository;
use App\Tests\Support\AppTestCase;

final class HardeningTest extends AppTestCase
{
    public function testSecurityHeadersAndNonce(): void
    {
        $crawler = $this->client->request('GET', 'https://localhost/login');
        $headers = $this->client->getResponse()->headers;
        $nonce = (string) $crawler->filter('meta[name="csp-nonce"]')->attr('content');

        self::assertNotSame('', $nonce);
        self::assertStringContainsString("'nonce-$nonce'", (string) $headers->get('Content-Security-Policy'));
        self::assertCount(0, $crawler->filter('script:not([nonce])'));
        self::assertStringNotContainsString('data:', $crawler->filter('script[type="importmap"]')->text());
        self::assertSelectorExists('link[rel="stylesheet"]');
        self::assertNotNull($headers->get('Permissions-Policy'));
        self::assertNotNull($headers->get('Strict-Transport-Security'));
    }

    public function testPagesHaveNoInlineStylesOrHandlers(): void
    {
        $this->client->loginUser($this->createUser($this->adminRole()));
        foreach (['/admin', '/admin/template', '/admin/users', '/admin/users/new', '/admin/profile', '/admin/profile/2fa'] as $url) {
            $crawler = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertCount(0, $crawler->filter('[style], [onclick], [onsubmit], script:not([nonce])'), $url);
        }
    }

    public function testUnknownRoutesRequireAuthentication(): void
    {
        $this->client->request('POST', '/_components/UsersTable');
        self::assertResponseRedirects();
    }

    public function testOutOfRangeInputs(): void
    {
        $this->client->loginUser($this->admin());

        $this->client->request('GET', '/admin/users?page=9223372036854775807');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/users/99999999999/edit');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/admin/roles/99999999999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testSearchWildcardsAreEscaped(): void
    {
        $this->createUser();
        self::assertSame(0, $this->service(UserRepository::class)->searchPaginated('%%%', null, 1)->total);
    }

    public function testMessengerManagePermission(): void
    {
        $this->client->loginUser($this->createUser($this->roleWith(PermissionName::MessengerView)));
        $this->client->request('GET', '/admin/messenger');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('cdn.jsdelivr.net', (string) $this->client->getResponse()->headers->get('Content-Security-Policy'));

        $this->client->request('POST', '/admin/messenger/transport/failed/1/remove');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->admin());
        $this->client->request('POST', '/admin/messenger/transport/failed/999999/remove');
        self::assertNotSame(200, $this->client->getResponse()->getStatusCode());
    }

    public function testDashboardHidesAuditsWithoutPermission(): void
    {
        $this->client->loginUser($this->createUser($this->roleWith(PermissionName::DashboardView)));
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('main', 'Auditorias');
    }
}
