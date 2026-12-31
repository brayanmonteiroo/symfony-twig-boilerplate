<?php

declare(strict_types=1);

namespace App\Realtime\Presentation\Controller;

use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Application\PresenceReaderInterface;
use App\Realtime\Application\RealtimeActionInterface;
use App\Realtime\Application\SubscriberProviderInterface;
use App\Realtime\Application\TopicRegistry;
use App\Realtime\Domain\Exception\InvalidRealtimeAction;
use App\Realtime\Domain\Exception\RealtimeDenied;
use App\Realtime\Infrastructure\Mercure\MercureGateway;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/realtime')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class RealtimeController extends AbstractController
{
    public const string CSRF_ID = 'realtime';
    private const int MAX_TOPICS = 20;

    public function __construct(
        #[Autowire(param: 'app.realtime.enabled')]
        private readonly bool $enabled,
        private readonly SubscriberProviderInterface $subscribers,
        private readonly TopicRegistry $registry,
        private readonly MercureGateway $gateway,
        #[Target('realtime_authorize')]
        private readonly RateLimiterFactoryInterface $authorizeLimiter,
        #[Target('realtime_action')]
        private readonly RateLimiterFactoryInterface $actionLimiter,
    ) {
    }

    #[Route('/authorize', name: 'realtime_authorize', methods: ['POST'])]
    public function authorize(Request $request): JsonResponse
    {
        $subscriber = $this->guard($request, $this->authorizeLimiter);
        $requested = $this->body($request)['topics'] ?? [];
        if (!\is_array($requested) || \count($requested) > self::MAX_TOPICS) {
            return $this->json(['error' => 'Lista de tópicos inválida.'], 400);
        }

        $topics = [];
        $presence = [];
        $denied = [];
        foreach (array_unique(array_filter($requested, \is_string(...))) as $topic) {
            $authorizer = $this->registry->authorize($subscriber, $topic);
            if (null === $authorizer) {
                $denied[] = $topic;
                continue;
            }
            $topics[] = $topic;
            if ($authorizer->hasPresence()) {
                $presence[] = $topic;
            }
        }

        if ([] === $topics) {
            return $this->json(['error' => 'Nenhum tópico autorizado.', 'denied' => $denied], 403);
        }

        $response = $this->json([
            'hub' => $this->gateway->hubPath(),
            'topics' => array_combine($topics, array_map($this->gateway->url(...), $topics)),
            'presence' => (object) array_combine($presence, array_map($this->gateway->presenceMatcher(...), $presence)),
            'denied' => $denied,
            'cursor' => $this->gateway->cursor(),
            'expiresIn' => MercureGateway::TOKEN_TTL,
        ]);
        $response->headers->setCookie($this->gateway->authorize($request, $subscriber, $topics, $presence));
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    #[Route('/presence', name: 'realtime_presence', methods: ['GET'])]
    public function presence(Request $request, PresenceReaderInterface $presence): JsonResponse
    {
        $subscriber = $this->guard($request, $this->authorizeLimiter, false);
        $topic = $request->query->getString('topic');
        if (!$this->registry->authorize($subscriber, $topic)?->hasPresence()) {
            return $this->json(['error' => 'Acesso negado.'], 403);
        }

        try {
            return $this->json(['members' => $presence->members($topic)]);
        } catch (\Throwable) {
            return $this->json(['error' => 'Presença indisponível.'], 503);
        }
    }

    /**
     * @param iterable<RealtimeActionInterface> $actions
     */
    #[Route('/actions/{name}', name: 'realtime_action', methods: ['POST'], requirements: ['name' => '[a-z0-9._-]+'])]
    public function action(string $name, Request $request, #[AutowireIterator(RealtimeActionInterface::TAG)] iterable $actions): JsonResponse
    {
        $subscriber = $this->guard($request, $this->actionLimiter);

        foreach ($actions as $action) {
            if ($action->name() !== $name) {
                continue;
            }
            try {
                return $this->json((object) $action->handle($subscriber, $this->body($request)));
            } catch (RealtimeDenied $e) {
                return $this->json(['error' => $e->getMessage() ?: 'Acesso negado.'], 403);
            } catch (InvalidRealtimeAction $e) {
                return $this->json(['error' => $e->getMessage()], 422);
            }
        }

        return $this->json(['error' => 'Ação desconhecida.'], 404);
    }

    private function guard(Request $request, RateLimiterFactoryInterface $limiter, bool $csrf = true): Subscriber
    {
        if (!$this->enabled) {
            throw $this->createNotFoundException();
        }
        $subscriber = $this->subscribers->current() ?? throw $this->createAccessDeniedException();
        if ($csrf && !$this->isCsrfTokenValid(self::CSRF_ID, $request->headers->get('X-CSRF-Token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }
        if (!$limiter->create((string) $subscriber->id)->consume()->isAccepted()) {
            throw new HttpException(429, 'Muitas requisições.');
        }

        return $subscriber;
    }

    /**
     * @return array<string, mixed>
     */
    private function body(Request $request): array
    {
        $content = $request->getContent();
        if (\strlen($content) > 16384) {
            throw new HttpException(413);
        }
        try {
            /** @var array<string, mixed> $body */
            $body = '' === $content ? [] : $request->toArray();
        } catch (JsonException) {
            throw new HttpException(400, 'JSON inválido.');
        }

        return $body;
    }
}
