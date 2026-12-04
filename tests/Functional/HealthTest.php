<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthTest extends WebTestCase
{
    public function testHealthEndpointReturnsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/health');

        $status = $client->getResponse()->getStatusCode();
        self::assertContains($status, [200, 503]);
        self::assertResponseFormatSame('json');

        /** @var array{status: string, checks: array<string, string>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('status', $payload);
        self::assertArrayHasKey('checks', $payload);
        self::assertSame('ok', $payload['checks']['app']);
        self::assertArrayHasKey('database', $payload['checks']);
    }
}
