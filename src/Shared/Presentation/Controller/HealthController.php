<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    #[Route('/health', name: 'app_health', methods: ['GET'])]
    public function __invoke(Connection $connection): JsonResponse
    {
        $status = 'ok';
        $checks = [
            'app' => 'ok',
            'database' => 'ok',
        ];

        try {
            $connection->executeQuery('SELECT 1');
        } catch (\Throwable) {
            $status = 'degraded';
            $checks['database'] = 'error';
        }

        return $this->json([
            'status' => $status,
            'checks' => $checks,
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ], 'ok' === $status ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
