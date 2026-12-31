<?php

declare(strict_types=1);

namespace App\Realtime\Infrastructure\Mercure;

use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Application\PresenceReaderInterface;
use App\Realtime\Application\RealtimeTransportInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\Grant;
use Symfony\Component\Mercure\Update;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final readonly class MercureGateway implements RealtimeTransportInterface, PresenceReaderInterface
{
    public const int TOKEN_TTL = 300;
    private const string SUBSCRIPTIONS = '/.well-known/mercure/subscriptions';

    public function __construct(
        private HubInterface $hub,
        #[Target('mercure.client')]
        private HttpClientInterface $client,
        #[Autowire(env: 'MERCURE_URL')]
        private string $internalUrl,
        #[Autowire(env: 'DEFAULT_URI')]
        private string $baseUri,
    ) {
    }

    public function send(string $id, array $topics, string $payload): void
    {
        $this->hub->publish(new Update(array_map($this->url(...), $topics), $payload, private: true, id: $id));
    }

    public function url(string $topic): string
    {
        return rtrim($this->baseUri, '/').'/realtime/topics/'.$topic;
    }

    public function presenceMatcher(string $topic): string
    {
        return $this->collection($topic).'/:subscriber';
    }

    public function hubPath(): string
    {
        return (string) parse_url($this->hub->getPublicUrl(), \PHP_URL_PATH);
    }

    /**
     * @param list<string> $topics
     * @param list<string> $presence
     */
    public function authorize(Request $request, Subscriber $subscriber, array $topics, array $presence): Cookie
    {
        $grants = [];
        $plain = array_values(array_diff($topics, $presence));
        if ([] !== $plain) {
            $grants[] = new Grant([Grant::ACTION_SUBSCRIBE], array_map($this->url(...), $plain));
        }
        if ([] !== $presence) {
            $grants[] = new Grant([Grant::ACTION_SUBSCRIBE], array_map($this->url(...), $presence), $subscriber->toPresence());
            $grants[] = new Grant([Grant::ACTION_SUBSCRIBE], ['urlpattern' => array_map($this->presenceMatcher(...), $presence)]);
        }

        $factory = $this->hub->getFactory() ?? throw new \LogicException('Hub Mercure sem fábrica de tokens.');
        $expires = new \DateTimeImmutable('+'.self::TOKEN_TTL.' seconds');
        $token = $factory->create($grants, [
            'sub' => (string) $subscriber->id,
            'exp' => $expires,
        ]);
        $public = parse_url($this->hub->getPublicUrl()) ?: [];
        $secure = 'https' === strtolower((string) ($public['scheme'] ?? ''));

        // Cookie host-only: localhost e 127.0.0.1 são hosts diferentes, e o hub
        // público é o mesmo caminho da página. O domínio fixo de MERCURE_PUBLIC_URL
        // impedia a autorização quando o navegador abria o outro endereço.
        return Cookie::create(
            $this->hub->getCookieName(),
            $token,
            $expires,
            (string) ($public['path'] ?? '/.well-known/mercure'),
            null,
            $secure,
            true,
            false,
            Cookie::SAMESITE_LAX,
        );
    }

    /**
     * Posição atual do histórico, usada para não perder eventos entre a autorização e a conexão.
     */
    public function cursor(): ?string
    {
        try {
            $link = $this->fetch(self::SUBSCRIPTIONS)->getHeaders()['link'][0] ?? '';
        } catch (\Throwable) {
            return null;
        }

        return preg_match('/last-event-id="([^"]+)"/', $link, $m) ? $m[1] : null;
    }

    public function members(string $topic): array
    {
        $members = [];
        foreach ($this->fetch($this->collection($topic))->toArray()['subscriptions'] ?? [] as $subscription) {
            $payload = $subscription['payload'] ?? null;
            if (($subscription['active'] ?? false) && \is_array($payload) && isset($payload['id'])) {
                $members[(int) $payload['id']] = ['id' => (int) $payload['id'], 'name' => (string) ($payload['name'] ?? '')];
            }
        }

        return array_values($members);
    }

    public function ping(): void
    {
        $status = $this->client->request('GET', $this->internalUrl, ['timeout' => 2])->getStatusCode();
        if ($status >= 500) {
            throw new \RuntimeException(\sprintf('Hub Mercure respondeu %d.', $status));
        }
    }

    private function fetch(string $path): ResponseInterface
    {
        $factory = $this->hub->getFactory() ?? throw new \LogicException('Hub Mercure sem fábrica de tokens.');
        $token = $factory->create([new Grant([Grant::ACTION_SUBSCRIBE], [$path])], ['exp' => new \DateTimeImmutable('+60 seconds')]);

        return $this->client->request('GET', substr($this->internalUrl, 0, -\strlen('/.well-known/mercure')).$path, ['auth_bearer' => $token]);
    }

    private function collection(string $topic): string
    {
        return self::SUBSCRIPTIONS.'/exact/'.rawurlencode($this->url($topic));
    }
}
