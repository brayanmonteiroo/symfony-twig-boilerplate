<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Controller;

use App\Shared\Application\Health\HealthChecker;
use App\Shared\Application\Health\HealthCheckInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    public function __construct(
        private readonly HealthChecker $checker,
    ) {
    }

    #[Route('/health', name: 'app_health', methods: ['GET'])]
    public function app(): JsonResponse
    {
        return $this->respond(HealthCheckInterface::GROUP_APP, ['app' => 'ok']);
    }

    #[Route('/health/workers', name: 'app_health_workers', methods: ['GET'])]
    public function workers(): JsonResponse
    {
        return $this->respond(HealthCheckInterface::GROUP_WORKERS, []);
    }

    /**
     * @param array<string, string> $initial
     */
    private function respond(string $group, array $initial): JsonResponse
    {
        $report = $this->checker->run($group);

        return $this->json([
            'status' => $report->healthy ? 'ok' : 'degraded',
            'checks' => $initial + $report->checks,
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ], $report->healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
