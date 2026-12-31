<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

final class SecurityHeadersListener implements ResetInterface
{
    private const string CDN = 'https://cdn.jsdelivr.net';

    private ?string $nonce = null;

    public function __construct(
        #[Autowire(param: 'app.csp_enabled')]
        private readonly bool $cspEnabled,
    ) {
    }

    #[AsTwigFunction('csp_nonce')]
    public function nonce(): string
    {
        return $this->nonce ??= base64_encode(random_bytes(18));
    }

    #[AsEventListener(priority: -100)]
    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $headers = $event->getResponse()->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($this->cspEnabled && !$headers->has('Content-Security-Policy')) {
            $monitor = str_starts_with((string) $request->attributes->get('_route'), 'zenstruck_messenger_monitor');
            $headers->set('Content-Security-Policy', $monitor ? $this->monitorPolicy() : $this->policy());
        }
    }

    public function reset(): void
    {
        $this->nonce = null;
    }

    private function policy(): string
    {
        $nonce = "'nonce-".$this->nonce()."'";

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' $nonce",
            "style-src 'self' $nonce",
            "img-src 'self' data: blob:",
            "font-src 'self'",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    private function monitorPolicy(): string
    {
        $cdn = self::CDN;

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' $cdn",
            "style-src 'self' 'unsafe-inline' $cdn",
            "img-src 'self' data: blob:",
            "connect-src 'self' $cdn",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
