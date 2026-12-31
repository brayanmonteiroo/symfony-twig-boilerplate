<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Template;

use App\AccessControl\Domain\PermissionName;
use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Application\RealtimeActionInterface;
use App\Realtime\Application\RealtimePublisherInterface;
use App\Realtime\Domain\Exception\RealtimeDenied;
use App\Realtime\Domain\Topic;

final readonly class DemoTypingAction implements RealtimeActionInterface
{
    public function __construct(private RealtimePublisherInterface $publisher)
    {
    }

    public function name(): string
    {
        return 'template.typing';
    }

    public function handle(Subscriber $subscriber, array $payload): array
    {
        if (!$subscriber->can(PermissionName::TemplateView->value)) {
            throw new RealtimeDenied();
        }

        $this->publisher->publishEphemeral(new Topic(DemoTopicAuthorizer::TOPIC), new RealtimeEvent('template.typing', ['id' => $subscriber->id, 'author' => $subscriber->name]));

        return [];
    }
}
