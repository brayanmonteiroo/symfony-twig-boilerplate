<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Template;

use App\AccessControl\Domain\PermissionName;
use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Application\RealtimeActionInterface;
use App\Realtime\Application\RealtimePublisherInterface;
use App\Realtime\Application\TurboStreamPublisher;
use App\Realtime\Domain\Exception\InvalidRealtimeAction;
use App\Realtime\Domain\Exception\RealtimeDenied;
use App\Realtime\Domain\Topic;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class DemoSendAction implements RealtimeActionInterface
{
    public function __construct(
        private RealtimePublisherInterface $publisher,
        private TurboStreamPublisher $streams,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function name(): string
    {
        return 'template.send';
    }

    public function handle(Subscriber $subscriber, array $payload): array
    {
        if (!$subscriber->can(PermissionName::TemplateView->value)) {
            throw new RealtimeDenied();
        }

        $text = \is_string($payload['text'] ?? null) ? trim($payload['text']) : '';
        if ('' === $text || mb_strlen($text) > 200) {
            throw new InvalidRealtimeAction('Escreva uma mensagem de até 200 caracteres.');
        }

        $topic = new Topic(DemoTopicAuthorizer::TOPIC);
        $data = ['author' => $subscriber->name, 'text' => $text];
        $this->transaction->run(function () use ($topic, $data): void {
            $this->publisher->publish($topic, new RealtimeEvent('template.message', $data));
            $this->streams->publish($topic, 'prepend', 'realtime-demo-feed', 'admin/template/_realtime_item.html.twig', $data);
        });

        return ['sent' => true];
    }
}
