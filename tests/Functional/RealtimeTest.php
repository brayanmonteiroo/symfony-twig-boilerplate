<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\Dto\RoleInput;
use App\AccessControl\Application\UseCase\UpdateRole;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\UseCase\ChangePassword;
use App\Identity\Application\UseCase\UpdateUser;
use App\Identity\Domain\Entity\User;
use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Application\Message\DeliverRealtimeEventMessage;
use App\Realtime\Application\Message\RelayRealtimeOutboxMessage;
use App\Realtime\Application\MessageHandler\DeliverRealtimeEventHandler;
use App\Realtime\Application\RealtimePublisherInterface;
use App\Realtime\Domain\Topic;
use App\Realtime\Infrastructure\Mercure\RecordingHub;
use App\Shared\Application\TransactionRunnerInterface;
use App\Tests\Support\AppTestCase;
use Doctrine\DBAL\Connection;

final class RealtimeTest extends AppTestCase
{
    private string $csrf = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->service(Connection::class)->executeStatement('DELETE FROM realtime_outbox');
    }

    public function testAuthorizeGrantsOnlyAllowedTopics(): void
    {
        $user = $this->createUser();
        $this->signIn($user);
        $own = 'users/'.$user->getId();

        $body = $this->post('/realtime/authorize', ['topics' => [$own, 'users/999999999', 'template/demo', 'unknown/1', '../etc']]);

        self::assertResponseIsSuccessful();
        self::assertSame([$own], array_keys($body['topics']));
        self::assertCount(4, $body['denied']);
        self::assertSame('cursor-1', $body['cursor']);

        $cookie = $this->client->getResponse()->headers->getCookies()[0];
        self::assertSame('mercure_access_token', $cookie->getName());
        self::assertTrue($cookie->isHttpOnly());
        self::assertSame('/.well-known/mercure', $cookie->getPath());
        self::assertNull($cookie->getDomain());
    }

    public function testAuthorizeWorksWhenBrowserUsesLoopbackAddress(): void
    {
        $user = $this->createUser();
        $this->signIn($user);
        $own = 'users/'.$user->getId();

        $this->client->request('POST', '/realtime/authorize', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $this->csrf,
            'HTTP_HOST' => '127.0.0.1:8080',
        ], content: (string) json_encode(['topics' => [$own]]));

        self::assertResponseIsSuccessful();
        $cookie = $this->client->getResponse()->headers->getCookies()[0];
        self::assertSame('mercure_access_token', $cookie->getName());
        self::assertNull($cookie->getDomain());
        $claims = json_decode((string) base64_decode(strtr(explode('.', (string) $cookie->getValue())[1], '-_', '+/')), true);
        self::assertSame((string) $user->getId(), $claims['sub']);
        self::assertLessThanOrEqual(time() + 301, $claims['exp']);
        self::assertSame(['subscribe'], $claims['authorization_details'][0]['actions']);
    }

    public function testAuthorizeRejectsInvalidRequests(): void
    {
        $this->client->request('POST', '/realtime/authorize');
        self::assertResponseRedirects();

        $this->signIn($this->createUser());
        $this->post('/realtime/authorize', ['topics' => ['unknown/1']]);
        self::assertResponseStatusCodeSame(403);
        $this->post('/realtime/authorize', ['topics' => array_fill(0, 21, 'a')]);
        self::assertResponseStatusCodeSame(400);
        $this->csrf = 'invalido';
        $this->post('/realtime/authorize', ['topics' => ['a']]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testLogoutClearsCookie(): void
    {
        $this->signIn($this->createUser());
        $crawler = $this->client->request('GET', '/admin/profile');
        $this->client->submit($crawler->filter('form[action="/logout"]')->form());

        $cookies = array_filter($this->client->getResponse()->headers->getCookies(), static fn ($c): bool => 'mercure_access_token' === $c->getName());
        self::assertCount(1, $cookies);
        self::assertTrue(array_values($cookies)[0]->isCleared());
    }

    public function testOutboxDeliversAfterCommitOnlyOnce(): void
    {
        $publisher = $this->service(RealtimePublisherInterface::class);
        $transaction = $this->service(TransactionRunnerInterface::class);

        try {
            $transaction->run(function () use ($publisher): void {
                $publisher->publish(new Topic('orders/1'), new RealtimeEvent('order.paid'));
                throw new \DomainException('rollback');
            });
        } catch (\DomainException) {
        }
        self::assertCount(0, $this->dispatched(DeliverRealtimeEventMessage::class));

        $transaction->run(function () use ($publisher): void {
            $publisher->publish([new Topic('orders/1'), new Topic('orders')], new RealtimeEvent('order.paid', ['total' => 10]));
            self::assertCount(1, $this->dispatched(DeliverRealtimeEventMessage::class));
        });
        $message = $this->dispatched(DeliverRealtimeEventMessage::class)[0];
        $this->dispatch($message);
        $this->consume();

        $updates = $this->service(RecordingHub::class)->updates;
        self::assertCount(1, $updates);
        self::assertTrue($updates[0]->isPrivate());
        self::assertCount(2, $updates[0]->getTopics());
        $envelope = json_decode($updates[0]->getData(), true);
        self::assertSame(['id', 'type', 'version', 'occurredAt', 'topics', 'data'], array_keys($envelope));
        self::assertSame(['total' => 10], $envelope['data']);
    }

    public function testFailedDeliveryIsRelayedAndOldEventsPurged(): void
    {
        $hub = $this->service(RecordingHub::class);
        $publisher = $this->service(RealtimePublisherInterface::class);
        $db = $this->service(Connection::class);

        $hub->failing = true;
        $publisher->publishEphemeral(new Topic('orders/1'), new RealtimeEvent('typing'));
        $publisher->publish(new Topic('orders/1'), new RealtimeEvent('order.paid'));
        try {
            ($this->service(DeliverRealtimeEventHandler::class))($this->dispatched(DeliverRealtimeEventMessage::class)[0]);
            self::fail('A falha deveria propagar.');
        } catch (\RuntimeException) {
        }
        self::assertSame(1, (int) $db->fetchOne('SELECT attempts FROM realtime_outbox'));

        $hub->failing = false;
        $db->executeStatement('DELETE FROM messenger_messages');
        $db->executeStatement("UPDATE realtime_outbox SET created_at = created_at - interval '5 minutes'");
        $this->em()->clear();
        $this->dispatch(new RelayRealtimeOutboxMessage());
        $this->consume();
        self::assertCount(1, $hub->updates);

        $db->executeStatement("UPDATE realtime_outbox SET created_at = created_at - interval '2 days'");
        $this->dispatch(new RelayRealtimeOutboxMessage());
        $this->consume();
        self::assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) FROM realtime_outbox'));
    }

    public function testActionsAndPresence(): void
    {
        $this->signIn($this->createUser($this->roleWith(PermissionName::TemplateView)));

        $body = $this->post('/realtime/authorize', ['topics' => ['template/demo']]);
        self::assertArrayHasKey('template/demo', $body['presence']);

        $this->client->request('GET', '/realtime/presence?topic=template/demo');
        self::assertSame('Ana', json_decode((string) $this->client->getResponse()->getContent(), true)['members'][0]['name']);

        $this->post('/realtime/actions/template.send', ['text' => '']);
        self::assertResponseStatusCodeSame(422);
        $this->post('/realtime/actions/nada', []);
        self::assertResponseStatusCodeSame(404);

        $this->post('/realtime/actions/template.send', ['text' => '<b>oi</b>']);
        self::assertResponseIsSuccessful();
        $this->consume();
        $updates = $this->service(RecordingHub::class)->updates;
        self::assertCount(2, $updates);
        $stream = json_decode($updates[1]->getData(), true)['data']['html'];
        self::assertStringContainsString('<turbo-stream action="prepend" target="realtime-demo-feed">', $stream);
        self::assertStringContainsString('&lt;b&gt;oi', $stream);

        $this->signIn($this->createUser());
        $this->post('/realtime/actions/template.send', ['text' => 'oi']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/realtime/presence?topic=template/demo');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAccountChangesForceReconnection(): void
    {
        $role = $this->roleWith(PermissionName::UsersView);
        $user = $this->createUser();
        $input = UserInput::fromUser($user);
        $input->userRoles = [(int) $role->getId()];
        ($this->service(UpdateUser::class))($user, $input, Actor::system());
        self::assertSame(['identity.roles_changed', 'realtime.reconnect'], $this->delivered());

        ($this->service(ChangePassword::class))($this->reloadUser($user), 'password', 'nova-senha-123');
        self::assertSame(['realtime.reconnect'], $this->delivered());

        $role = $this->em()->find(Role::class, $role->getId());
        self::assertNotNull($role);
        $roleInput = RoleInput::fromRole($role);
        $roleInput->permissions = [];
        ($this->service(UpdateRole::class))($role, $roleInput, Actor::system());
        self::assertSame(['realtime.reconnect'], $this->delivered());
    }

    public function testPublishCommand(): void
    {
        self::assertSame(0, $this->command('app:realtime:publish')->run(['topic' => 'users/1'])->statusCode);
        self::assertSame(1, $this->command('app:realtime:publish')->run(['topic' => 'Inválido!'])->statusCode);
        self::assertSame(['debug.ping'], $this->delivered());
    }

    private function signIn(User $user): void
    {
        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/profile');
        $this->csrf = json_decode((string) $crawler->filter('[data-realtime-root]')->attr('data-realtime-config-value'), true)['csrf'];
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function post(string $url, array $body): array
    {
        $this->client->request('POST', $url, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $this->csrf], content: (string) json_encode((object) $body));

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    /**
     * @return list<string>
     */
    private function delivered(): array
    {
        $hub = $this->service(RecordingHub::class);
        $this->consume();
        $types = array_map(static fn ($u): string => json_decode($u->getData(), true)['type'], $hub->updates);
        $hub->updates = [];

        return $types;
    }
}
