<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\AccessControl\Domain\Entity\Permission;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Domain\RoleName;
use App\Audit\Domain\Entity\AuditLog;
use App\Identity\Domain\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Receiver\ListableReceiverInterface;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;
use Symfony\Component\Messenger\Worker;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class AppTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->service(Connection::class)->executeStatement('DELETE FROM messenger_messages');
        foreach (['cache.rate_limiter', 'cache.two_factor'] as $id) {
            $pool = static::getContainer()->get($id);
            self::assertInstanceOf(CacheItemPoolInterface::class, $pool);
            $pool->clear();
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    protected function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    protected function em(): EntityManagerInterface
    {
        return $this->service(EntityManagerInterface::class);
    }

    protected function unique(string $prefix = 't'): string
    {
        return $prefix.'_'.bin2hex(random_bytes(5));
    }

    protected function admin(): User
    {
        return AdminUserFactory::ensure($this->em(), $this->service(UserPasswordHasherInterface::class));
    }

    protected function createUser(?Role $role = null): User
    {
        $name = $this->unique('user');
        $user = (new User())->setEmail($name.'@example.com')->setName($name);
        $user->setPassword($this->service(UserPasswordHasherInterface::class)->hashPassword($user, 'password'));
        if (null !== $role) {
            $user->addRole($role);
        }
        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    protected function createRole(): Role
    {
        $name = $this->unique('role');
        $role = new Role($name, $name);
        $this->em()->persist($role);
        $this->em()->flush();

        return $role;
    }

    protected function findUser(string $email): ?User
    {
        $this->em()->clear();

        return $this->em()->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    protected function reloadUser(User $user): User
    {
        $reloaded = $this->findUser($user->getEmail());
        self::assertNotNull($reloaded);

        return $reloaded;
    }

    protected function transport(): InMemoryTransport
    {
        $transport = static::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);

        return $transport;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    protected function dispatched(string $class): array
    {
        $messages = [];
        foreach ($this->outbox()->all() as $envelope) {
            $message = $envelope->getMessage();
            if ($message instanceof $class) {
                $messages[] = $message;
            }
        }
        foreach ($this->transport()->getSent() as $envelope) {
            $message = $envelope->getMessage();
            if ($message instanceof $class) {
                $messages[] = $message;
            }
        }

        return $messages;
    }

    protected function outbox(): ListableReceiverInterface
    {
        $outbox = static::getContainer()->get('messenger.transport.outbox');
        self::assertInstanceOf(ListableReceiverInterface::class, $outbox);

        return $outbox;
    }

    protected function dispatch(object $message): void
    {
        $this->service(MessageBusInterface::class)->dispatch($message);
    }

    /**
     * Consome a fila com um Worker real até ela esvaziar.
     */
    protected function consume(?ReceiverInterface $receiver = null, ?MessageBusInterface $bus = null, ?EventDispatcherInterface $dispatcher = null, string $name = 'async'): void
    {
        $dispatcher ??= $this->service(EventDispatcherInterface::class);
        $stop = static function (WorkerRunningEvent $event): void {
            if ($event->isWorkerIdle()) {
                $event->getWorker()->stop();
            }
        };
        $dispatcher->addListener(WorkerRunningEvent::class, $stop);

        try {
            $receivers = [$name => $receiver ?? $this->transport()];
            if (null === $receiver) {
                $transactional = static::getContainer()->get('messenger.transport.transactional');
                self::assertInstanceOf(ReceiverInterface::class, $transactional);
                $receivers = ['outbox' => $this->outbox(), 'transactional' => $transactional] + $receivers;
            }
            $worker = new Worker($receivers, $bus ?? $this->service(MessageBusInterface::class), $dispatcher);
            $worker->run(['sleep' => 0]);
        } finally {
            $dispatcher->removeListener(WorkerRunningEvent::class, $stop);
        }
    }

    protected function command(string $name): CommandTester
    {
        self::assertNotNull(self::$kernel);

        return new CommandTester((new Application(self::$kernel))->find($name));
    }

    /**
     * @param array<string, mixed>  $values
     * @param array<string, string> $choices campo de múltipla escolha => valor marcado
     */
    protected function submit(string $url, string $button, array $values, array $choices = []): void
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton($button)->form($values);
        foreach ($choices as $name => $value) {
            $node = $crawler->filter(\sprintf('input[name="%s[]"][value="%s"]', $name, $value))->getNode(0);
            self::assertInstanceOf(\DOMElement::class, $node);
            $field = new ChoiceFormField($node);
            $field->tick();
            $form->set($field);
        }
        $this->client->submit($form);
    }

    protected function submitDelete(string $listUrl, string $action): void
    {
        $crawler = $this->client->request('GET', $listUrl);
        $token = $crawler->filter(\sprintf('form[action="%s"] input[name="_token"]', $action))->attr('value');
        $this->client->request('POST', $action, ['_token' => $token]);
        self::assertResponseRedirects();
    }

    protected function roleWith(PermissionName ...$permissions): Role
    {
        $this->admin();
        $role = $this->createRole();
        foreach ($permissions as $permission) {
            $entity = $this->em()->getRepository(Permission::class)->findOneBy(['name' => $permission->value]);
            self::assertNotNull($entity);
            $role->addPermission($entity);
        }
        $this->em()->flush();

        return $role;
    }

    protected function adminRole(): Role
    {
        $this->admin();
        $role = $this->em()->getRepository(Role::class)->findOneBy(['name' => RoleName::Administrator->value]);
        self::assertNotNull($role);

        return $role;
    }

    protected function lastAudit(string $action): AuditLog
    {
        $log = $this->em()->getRepository(AuditLog::class)->findOneBy(['action' => $action], ['id' => 'DESC']);
        self::assertNotNull($log);

        return $log;
    }

    protected function linkFromQueuedEmail(): string
    {
        $this->consume();
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertSame(1, preg_match('/href="([^"]+)"/', (string) $email->getHtmlBody(), $matches));

        return html_entity_decode($matches[1] ?? '');
    }
}
