<?php

declare(strict_types=1);

namespace App\Realtime\Infrastructure\Mercure;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * O listener do bundle amarra o cookie ao host de MERCURE_PUBLIC_URL e ignora
 * localhost versus 127.0.0.1. Aqui o cookie sai no mesmo host da requisição.
 */
final readonly class ClearMercureCookieListener
{
    public function __construct(
        private HubInterface $hub,
        #[Autowire(param: 'app.realtime.enabled')]
        private bool $enabled,
    ) {
    }

    #[AsEventListener]
    public function onLogout(LogoutEvent $event): void
    {
        if (!$this->enabled) {
            return;
        }

        $response = $event->getResponse();
        if (null === $response) {
            return;
        }

        $public = parse_url($this->hub->getPublicUrl()) ?: [];
        $secure = 'https' === strtolower((string) ($public['scheme'] ?? ''));
        $response->headers->clearCookie(
            $this->hub->getCookieName(),
            (string) ($public['path'] ?? '/.well-known/mercure'),
            null,
            $secure,
            true,
            Cookie::SAMESITE_LAX,
        );
    }
}
