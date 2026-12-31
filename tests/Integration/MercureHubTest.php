<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Realtime\Infrastructure\Mercure\MercureGateway;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Mercure\Jwt\DefaultClaimsTokenFactory;
use Symfony\Component\Mercure\Jwt\FactoryTokenProvider;
use Symfony\Component\Mercure\Jwt\Grant;
use Symfony\Component\Mercure\Jwt\LcobucciFactory;

/**
 * Usa um hub real quando MERCURE_TEST_URL está definido.
 */
final class MercureHubTest extends KernelTestCase
{
    public function testPublishSubscribeAndPresence(): void
    {
        $env = static fn (string $k): string => (string) ($_SERVER[$k] ?? $_ENV[$k] ?? getenv($k));
        $url = $env('MERCURE_TEST_URL');
        if ('' === $url) {
            self::markTestSkipped('MERCURE_TEST_URL não definido.');
        }

        $public = $env('MERCURE_TEST_PUBLIC_URL');
        $claims = ['iss' => $env('MERCURE_JWT_ISSUER'), 'aud' => $public, 'sub' => 'test', 'client_id' => 'test'];
        $publisher = new DefaultClaimsTokenFactory(new LcobucciFactory($env('MERCURE_TEST_PUBLISHER_KEY'), jwtLifetime: 60), $claims);
        $subscriber = new DefaultClaimsTokenFactory(new LcobucciFactory($env('MERCURE_TEST_SUBSCRIBER_KEY'), jwtLifetime: 60), $claims);
        $client = HttpClient::create(['timeout' => 5]);
        $hub = new Hub($url, new FactoryTokenProvider($publisher, [new Grant([Grant::ACTION_PUBLISH], ['*'])]), $subscriber, $public, $client, 'mercure_access_token');
        $gateway = new MercureGateway($hub, new Authorization(new HubRegistry($hub), 60), $client, $url, 'http://localhost');

        $gateway->ping();
        $topic = 'tests/'.bin2hex(random_bytes(4));
        $match = $gateway->url($topic);
        $token = $subscriber->create([new Grant([Grant::ACTION_SUBSCRIBE], [$match], ['id' => 7, 'name' => 'Teste'])]);
        $stream = $client->request('GET', $url.'?match='.rawurlencode($match), ['auth_bearer' => $token, 'buffer' => false]);
        self::assertSame(200, $stream->getStatusCode());

        self::assertSame([['id' => 7, 'name' => 'Teste']], $gateway->members($topic));

        $id = bin2hex(random_bytes(8));
        $gateway->send($id, [$topic], '{"ok":true}');
        $received = '';
        foreach ($client->stream($stream, 5) as $chunk) {
            if ($chunk->isTimeout()) {
                break;
            }
            $received .= $chunk->getContent();
            if (str_contains($received, '{"ok":true}')) {
                break;
            }
        }
        $stream->cancel();

        self::assertStringContainsString('id: '.$id, $received);
        self::assertNotNull($gateway->cursor());
    }
}
