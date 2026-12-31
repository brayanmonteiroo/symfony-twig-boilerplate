<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Application\RoleDirectory;
use App\Audit\Application\AuditRecorder;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\EmailVerifier;
use App\Identity\Application\Message\CleanupResetPasswordRequestMessage;
use App\Identity\Application\Message\RequestPasswordResetMessage;
use App\Identity\Application\Message\SendVerificationEmailMessage;
use App\Identity\Application\UseCase\CreateUser;
use App\Identity\Domain\Entity\ResetPasswordRequest;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\Message\PurgeMessengerHistoryMessage;
use App\Shared\Application\TransactionRunnerInterface;
use App\Tests\Support\AppTestCase;
use Doctrine\DBAL\Connection;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\Bridge\Redis\Transport\Connection as RedisConnection;
use Symfony\Component\Messenger\Bridge\Redis\Transport\RedisTransport;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Transport\Receiver\ListableReceiverInterface;
use Symfony\Component\Messenger\Transport\Sender\SendersLocatorInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class MessengerTest extends AppTestCase
{
    public function testEveryApplicationMessageIsRoutedToAQueue(): void
    {
        $locator = static::getContainer()->get('messenger.senders_locator');
        self::assertInstanceOf(SendersLocatorInterface::class, $locator);

        $files = glob(\dirname(__DIR__, 2).'/src/*/Application/Message/*.php') ?: [];
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $class = 'App\\'.str_replace('/', '\\', substr($file, \strpos($file, '/src/') + 5, -4));
            self::assertTrue(class_exists($class), $class);
            $message = (new \ReflectionClass($class))->newInstanceWithoutConstructor();

            $senders = array_keys(iterator_to_array($locator->getSenders(new Envelope($message))));
            self::assertCount(1, $senders, $class);
            self::assertContains($senders[0], ['async', 'transactional'], $class);
        }
    }

    public function testPasswordResetIsQueuedAndEmailUsesConfiguredSender(): void
    {
        $user = $this->createUser();
        $this->submit('/reset-password', 'Enviar link', ['reset_password_request_form[email]' => strtoupper($user->getEmail())]);

        self::assertResponseRedirects('/reset-password/check-email');
        self::assertCount(1, $this->dispatched(RequestPasswordResetMessage::class));
        self::assertCount(0, $this->dispatched(SendEmailMessage::class));

        $this->consume();

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertEmailAddressContains($email, 'To', $user->getEmail());
        self::assertEmailAddressContains($email, 'From', Address::create((string) $_SERVER['MAILER_FROM'])->getAddress());
        self::assertMatchesRegularExpression('#href="http://[^/"]+/reset-password/reset/[A-Za-z0-9]+"#', (string) $email->getHtmlBody());
    }

    public function testPasswordResetIgnoresUnknownInactiveAndRepeatedRequests(): void
    {
        $inactive = $this->createUser()->setIsActive(false);
        $this->em()->flush();
        $active = $this->createUser();

        $this->dispatch(new RequestPasswordResetMessage('ninguem@example.com'));
        $this->dispatch(new RequestPasswordResetMessage($inactive->getEmail()));
        $this->dispatch(new RequestPasswordResetMessage($active->getEmail()));
        $this->dispatch(new RequestPasswordResetMessage($active->getEmail()));
        $this->consume();

        self::assertCount(0, $this->transport()->getRejected());
        self::assertEmailCount(1);
    }

    public function testVerificationEmailIsDeduplicatedWhileQueued(): void
    {
        $user = $this->createUser();
        $verifier = $this->service(EmailVerifier::class);

        $verifier->queueVerification($user);
        $verifier->queueVerification($user);
        self::assertCount(1, $this->dispatched(SendVerificationEmailMessage::class));

        $this->consume();
        self::assertEmailCount(1);

        $verifier->queueVerification($user);
        self::assertCount(1, $this->dispatched(SendVerificationEmailMessage::class));
    }

    public function testVerificationEmailFollowsTheTransaction(): void
    {
        $input = new UserInput();
        $input->name = 'Teste';
        $input->email = $this->unique().'@example.com';
        $input->plainPassword = 'password123';
        $input->sendVerification = true;

        $failing = new class implements TransactionRunnerInterface {
            public function run(callable $operation): mixed
            {
                throw new \RuntimeException('rollback');
            }
        };
        $createUser = new CreateUser(
            $this->service(UserRepositoryInterface::class),
            $this->service(RoleDirectory::class),
            $this->service(PrivilegeGuard::class),
            $this->service(UserPasswordHasherInterface::class),
            $this->service(EmailVerifier::class),
            $this->service(AuditRecorder::class),
            $failing,
        );

        try {
            $createUser($input, Actor::system());
            self::fail('A falha da transação deveria propagar.');
        } catch (\RuntimeException $e) {
            self::assertSame('rollback', $e->getMessage());
        }
        self::assertCount(0, $this->dispatched(SendVerificationEmailMessage::class));

        try {
            $this->service(TransactionRunnerInterface::class)->run(function () use ($input): void {
                ($this->service(CreateUser::class))($input, Actor::system());
                self::assertCount(1, $this->dispatched(SendVerificationEmailMessage::class));
                throw new \DomainException('rollback');
            });
        } catch (\DomainException) {
        }
        self::assertCount(0, $this->dispatched(SendVerificationEmailMessage::class));
        $this->em()->clear();

        $user = ($this->service(CreateUser::class))($input, Actor::system());
        self::assertSame($user->getId(), $this->dispatched(SendVerificationEmailMessage::class)[0]->userId);
    }

    public function testCleanupRemovesOldResetRequests(): void
    {
        $user = $this->createUser();
        $old = $this->unique('o');
        $recent = $this->unique('r');
        $this->em()->persist(new ResetPasswordRequest($user, new \DateTimeImmutable('-10 days'), $old, 'hash'));
        $this->em()->persist(new ResetPasswordRequest($user, new \DateTimeImmutable('+1 hour'), $recent, 'hash'));
        $this->em()->flush();

        $this->dispatch(new CleanupResetPasswordRequestMessage());
        $this->consume();

        $db = $this->service(Connection::class);
        self::assertFalse($db->fetchOne('SELECT id FROM reset_password_request WHERE selector = ?', [$old]));
        self::assertNotFalse($db->fetchOne('SELECT id FROM reset_password_request WHERE selector = ?', [$recent]));
    }

    public function testHistoryIsRecordedAndPurged(): void
    {
        $db = $this->service(Connection::class);
        $db->executeStatement('DELETE FROM messenger_processed_messages');

        $this->dispatch(new CleanupResetPasswordRequestMessage());
        $this->consume();
        self::assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) FROM messenger_processed_messages'));

        $db->executeStatement("UPDATE messenger_processed_messages SET dispatched_at = dispatched_at - interval '40 days', received_at = received_at - interval '40 days', finished_at = finished_at - interval '40 days'");
        $this->dispatch(new PurgeMessengerHistoryMessage());
        $this->consume();

        self::assertSame([PurgeMessengerHistoryMessage::class], $db->fetchFirstColumn('SELECT message_type FROM messenger_processed_messages'));
    }

    public function testFailingMessageIsRetriedAndThenSentToFailed(): void
    {
        $attempts = 0;
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([
            CleanupResetPasswordRequestMessage::class => [static function () use (&$attempts): void {
                ++$attempts;
                throw new \RuntimeException('falha transitória');
            }],
        ]))]);

        $this->transport()->send(new Envelope(new CleanupResetPasswordRequestMessage()));
        $this->consume(bus: $bus);

        self::assertSame(4, $attempts);
        $failed = static::getContainer()->get('messenger.transport.failed');
        self::assertInstanceOf(ListableReceiverInterface::class, $failed);
        $envelopes = iterator_to_array($failed->all(), false);
        self::assertCount(1, $envelopes);
        self::assertInstanceOf(CleanupResetPasswordRequestMessage::class, $envelopes[0]->getMessage());
        $this->service(Connection::class)->executeStatement('DELETE FROM messenger_messages');
    }

    public function testRoundTripThroughRealRedis(): void
    {
        $dsn = (string) ($_SERVER['REDIS_STATE_URL'] ?? '');
        $stream = $this->unique('test_stream');
        $transport = new RedisTransport(RedisConnection::fromDsn($dsn, ['stream' => $stream, 'timeout' => 2, 'read_timeout' => 2]));

        try {
            $transport->setup();
            $transport->send(new Envelope(new CleanupResetPasswordRequestMessage()));
            self::assertSame(1, $transport->getMessageCount());

            $this->consume($transport);

            self::assertSame(0, $transport->getMessageCount());
        } finally {
            $redis = RedisAdapter::createConnection($dsn);
            if ($redis instanceof \Redis) {
                $redis->del($stream, $stream.'__queue');
            }
        }
    }
}
