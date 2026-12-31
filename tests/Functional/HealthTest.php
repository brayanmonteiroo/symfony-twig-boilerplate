<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Application\Message\CleanupResetPasswordRequestMessage;
use App\Shared\Application\Health\HealthChecker;
use App\Shared\Application\Health\HealthCheckInterface;
use App\Shared\Infrastructure\Health\QueueHealthCheck;
use App\Shared\Infrastructure\Health\RedisHealthCheck;
use App\Shared\Infrastructure\Health\WorkerHealthCheck;
use App\Shared\Infrastructure\Messenger\WorkerHeartbeatListener;
use App\Tests\Support\AppTestCase;
use Doctrine\DBAL\Connection;
use Psr\Log\NullLogger;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\TransportInterface;
use Zenstruck\Messenger\Monitor\Transports;
use Zenstruck\Messenger\Monitor\Workers;

final class HealthTest extends AppTestCase
{
    public function testHealthEndpoint(): void
    {
        self::assertSame(['app' => 'ok', 'database' => 'ok', 'storage' => 'ok', 'redis' => 'ok', 'redis_cache' => 'ok'], $this->checks('/health'));
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('var/storage', $content);
        self::assertStringNotContainsString('.health/', $content);
    }

    public function testWorkersEndpoint(): void
    {
        self::assertSame(['realtime' => 'ok', 'queue' => 'ok', 'outbox' => 'ok', 'failed' => 'ok', 'worker' => 'ok', 'scheduler' => 'ok'], $this->checks('/health/workers'));
    }

    public function testTooManyFailedMessagesDegradesWithoutLeakingDetails(): void
    {
        $failed = static::getContainer()->get('messenger.transport.failed');
        self::assertInstanceOf(TransportInterface::class, $failed);
        for ($i = 0; $i <= (int) $_SERVER['HEALTH_FAILED_MAX']; ++$i) {
            $failed->send(new Envelope(new CleanupResetPasswordRequestMessage()));
        }

        try {
            $this->client->request('GET', '/health/workers');
            self::assertResponseStatusCodeSame(503);
            $content = (string) $this->client->getResponse()->getContent();
            self::assertStringContainsString('"failed":"error"', $content);
            self::assertStringNotContainsString('limite', $content);
        } finally {
            $this->service(Connection::class)->executeStatement('DELETE FROM messenger_messages');
        }
    }

    public function testUnavailableRedisAndMissingWorkerFail(): void
    {
        $checker = new HealthChecker([
            new RedisHealthCheck('redis', 'redis://127.0.0.1:1'),
            new WorkerHealthCheck($this->service(Workers::class), 'worker', 'async', true),
            new QueueHealthCheck($this->service(Transports::class), 'failed', 'failed', -1),
        ], new NullLogger());

        self::assertSame(['redis' => 'error'], $checker->run(HealthCheckInterface::GROUP_APP)->checks);

        $storage = new HealthChecker([
            new class implements HealthCheckInterface {
                public function name(): string
                {
                    return 'storage';
                }

                public function group(): string
                {
                    return self::GROUP_APP;
                }

                public function check(): void
                {
                    throw new \RuntimeException('var/storage/default/.health/segredo');
                }
            },
        ], new NullLogger());
        self::assertSame(['storage' => 'error'], $storage->run(HealthCheckInterface::GROUP_APP)->checks);
        self::assertSame(['worker' => 'error', 'failed' => 'error'], $checker->run(HealthCheckInterface::GROUP_WORKERS)->checks);
    }

    public function testHeartbeatFile(): void
    {
        $file = sys_get_temp_dir().'/'.$this->unique('hb');
        $listener = new WorkerHeartbeatListener($file);
        $listener->touch();
        self::assertFileExists($file);
        $listener->clear();
        self::assertFileDoesNotExist($file);
    }

    /**
     * @return array<string, string>
     */
    private function checks(string $url): array
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertResponseFormatSame('json');

        /** @var array{status: string, checks: array<string, string>} $payload */
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('ok', $payload['status']);

        return $payload['checks'];
    }
}
