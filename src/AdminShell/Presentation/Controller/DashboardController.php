<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Controller;

use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Infrastructure\Persistence\RoleRepository;
use App\Audit\Infrastructure\Persistence\AuditLogRepository;
use App\Identity\Infrastructure\Persistence\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    #[IsGranted(PermissionName::DashboardView->value)]
    public function __invoke(
        UserRepository $userRepository,
        RoleRepository $roleRepository,
        AuditLogRepository $auditLogRepository,
    ): Response {
        return $this->render('admin/dashboard/index.html.twig', [
            'usersCount' => $userRepository->count([]),
            'rolesCount' => $roleRepository->count([]),
            'auditsCount' => $auditLogRepository->count([]),
            'recentAudits' => $auditLogRepository->search(limit: 5),
        ]);
    }
}
