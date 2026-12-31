<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Security;

use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Impede que a aplicação rode em produção com segredos ausentes, fracos ou de desenvolvimento.
 */
final readonly class ProductionSecretsGuard
{
    private const array KNOWN = [
        'a96ca0992cd72df38068591b962b20e560ce05ad8a777ba4593297f17613bc0b',
        '5ea2df6fddaa8ece4eb7b0c400726d61ba40fc3f2fa7b49a5118138718630c66',
        '05616b9ec13b37098d34b6bec052493f367827d7a8039cd587d3f307d276d691',
        '6496619e21aa1dd76e99779bdd7ab05a27d6dd7e247778b87ed0f120389f4a63',
        '50cd8552a5896227c392d1ed90197542506aa2be0285584f3bf9a2a03729abaa',
        '358a5852382deb6e5a4eec699f94bc1af88c24d465146ca1b00ba3b04b297a81',
        '7857dd89c3f1e0be177a14384bd568dfce55c906a00bb84a7210bfd06ef9ee2f',
        '3d84683db4b11c1ef5fa648ebc11447ad443888a17faf09e0f2b7f755eaa6ff7',
    ];

    public function __construct(
        #[Autowire(param: 'kernel.environment')]
        private string $environment,
        #[Autowire(env: 'APP_SECRET')]
        #[\SensitiveParameter]
        private string $appSecret,
        #[Autowire(env: 'TOTP_ENCRYPTION_KEY')]
        #[\SensitiveParameter]
        private string $totpKey,
        #[Autowire(param: 'app.realtime.enabled')]
        private bool $realtime = false,
        #[Autowire(env: 'MERCURE_PUBLISHER_JWT_KEY')]
        #[\SensitiveParameter]
        private string $publisherKey = '',
        #[Autowire(env: 'MERCURE_SUBSCRIBER_JWT_KEY')]
        #[\SensitiveParameter]
        private string $subscriberKey = '',
    ) {
    }

    #[AsEventListener(priority: 4096)]
    public function onRequest(RequestEvent $event): void
    {
        $this->check();
    }

    #[AsEventListener(event: ConsoleEvents::COMMAND)]
    public function onCommand(ConsoleCommandEvent $event): void
    {
        $name = (string) $event->getCommand()?->getName();
        // Comandos executados durante o build da imagem.
        if (preg_match('/^(cache:|assets:|asset-map:|importmap:|tailwind:)/', $name)) {
            return;
        }
        $this->check();
    }

    public function check(): void
    {
        if ('prod' !== $this->environment) {
            return;
        }

        if (\strlen($this->appSecret) < 32 || $this->isKnown($this->appSecret)) {
            throw new \RuntimeException('APP_SECRET ausente, curto ou de desenvolvimento. Gere com: openssl rand -hex 32');
        }
        $key = base64_decode($this->totpKey, true);
        if (false === $key || 32 !== \strlen($key) || $this->isKnown($this->totpKey)) {
            throw new \RuntimeException('TOTP_ENCRYPTION_KEY ausente, inválida ou de desenvolvimento. Gere com: openssl rand -base64 32');
        }

        if ($this->realtime) {
            foreach ([$this->publisherKey, $this->subscriberKey] as $mercureKey) {
                if (\strlen($mercureKey) < 32 || $this->isKnown($mercureKey)) {
                    throw new \RuntimeException('Chave do Mercure ausente, curta ou de desenvolvimento. Gere com: openssl rand -hex 32');
                }
            }
            if ($this->publisherKey === $this->subscriberKey) {
                throw new \RuntimeException('As chaves de publicação e assinatura do Mercure devem ser diferentes.');
            }
        }
    }

    private function isKnown(string $secret): bool
    {
        return \in_array(hash('sha256', $secret), self::KNOWN, true);
    }
}
