<?php

declare(strict_types=1);

namespace App\Realtime\Infrastructure\Mercure;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\StaticTokenProvider;
use Symfony\Component\Mercure\MockHub;
use Symfony\Component\Mercure\Update;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Hub em memória usado nos testes.
 */
final class RecordingHub
{
    /** @var list<Update> */
    public array $updates = [];

    public bool $failing = false;

    public function create(HubInterface $hub): MockHub
    {
        $factory = $hub->getFactory();

        return new MockHub($hub->getPublicUrl(), new StaticTokenProvider('a.b.c'), function (Update $update): string {
            if ($this->failing) {
                throw new \RuntimeException('Hub indisponível.');
            }
            $this->updates[] = $update;

            return (string) $update->getId();
        }, $factory, null, $hub->getCookieName());
    }

    public function client(): HttpClientInterface
    {
        return new MockHttpClient(static fn (): MockResponse => new MockResponse(
            '{"subscriptions":[{"active":true,"payload":{"id":1,"name":"Ana"}}]}',
            ['response_headers' => ['link' => '</.well-known/mercure>; rel="mercure"; last-event-id="cursor-1"']],
        ));
    }
}
