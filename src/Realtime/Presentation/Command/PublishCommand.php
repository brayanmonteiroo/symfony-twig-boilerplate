<?php

declare(strict_types=1);

namespace App\Realtime\Presentation\Command;

use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Application\RealtimePublisherInterface;
use App\Realtime\Domain\Topic;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:realtime:publish', description: 'Publica um evento de tempo real para depuração.')]
final readonly class PublishCommand
{
    public function __construct(
        #[Autowire(param: 'app.realtime.enabled')]
        private bool $enabled,
        private RealtimePublisherInterface $publisher,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Tópico, ex.: users/1')] string $topic,
        #[Argument(description: 'Tipo do evento')] string $type = 'debug.ping',
        #[Argument(description: 'Dados em JSON')] string $data = '{}',
    ): int {
        if (!$this->enabled) {
            $io->error('Tempo real desligado (REALTIME_ENABLED=0).');

            return Command::FAILURE;
        }

        $payload = json_decode($data, true);
        if (!Topic::isValid($topic) || !\is_array($payload)) {
            $io->error('Tópico ou JSON inválido.');

            return Command::FAILURE;
        }

        /* @var array<string, mixed> $payload */
        $this->publisher->publish(new Topic($topic), new RealtimeEvent($type, $payload));
        $io->success(\sprintf('Evento "%s" enfileirado para %s.', $type, $topic));

        return Command::SUCCESS;
    }
}
