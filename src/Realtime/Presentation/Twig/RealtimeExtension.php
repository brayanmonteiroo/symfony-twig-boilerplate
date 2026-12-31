<?php

declare(strict_types=1);

namespace App\Realtime\Presentation\Twig;

use App\Realtime\Application\SubscriberProviderInterface;
use App\Realtime\Domain\Topic;
use App\Realtime\Presentation\Controller\RealtimeController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Attribute\AsTwigFunction;

final readonly class RealtimeExtension
{
    public function __construct(
        #[Autowire(param: 'app.realtime.enabled')]
        private bool $enabled,
        private SubscriberProviderInterface $subscribers,
        private CsrfTokenManagerInterface $csrf,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * @return array{authorize: string, presence: string, actions: string, csrf: string, topic: string}|null
     */
    #[AsTwigFunction('realtime_config')]
    public function config(): ?array
    {
        $subscriber = $this->enabled ? $this->subscribers->current() : null;
        if (null === $subscriber) {
            return null;
        }

        return [
            'authorize' => $this->urls->generate('realtime_authorize'),
            'presence' => $this->urls->generate('realtime_presence'),
            'actions' => substr($this->urls->generate('realtime_action', ['name' => 'x']), 0, -1),
            'csrf' => $this->csrf->getToken(RealtimeController::CSRF_ID)->getValue(),
            'topic' => Topic::user($subscriber->id)->name,
        ];
    }
}
