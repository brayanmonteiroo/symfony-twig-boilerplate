<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Domain\Topic;
use Twig\Environment;

final readonly class TurboStreamPublisher
{
    private const array ACTIONS = ['append', 'prepend', 'replace', 'update', 'remove', 'before', 'after'];

    public function __construct(
        private RealtimePublisherInterface $publisher,
        private Environment $twig,
    ) {
    }

    /**
     * @param Topic|list<Topic>    $topics
     * @param array<string, mixed> $context
     */
    public function publish(Topic|array $topics, string $action, string $target, ?string $template = null, array $context = []): void
    {
        if (!\in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException(\sprintf('Ação Turbo Stream inválida: "%s".', $action));
        }

        $content = null === $template ? '' : $this->twig->render($template, $context);
        $html = \sprintf('<turbo-stream action="%s" target="%s"><template>%s</template></turbo-stream>', $action, htmlspecialchars($target, \ENT_QUOTES), $content);

        $this->publisher->publish($topics, new RealtimeEvent(RealtimeEvent::STREAM, ['html' => $html]));
    }
}
