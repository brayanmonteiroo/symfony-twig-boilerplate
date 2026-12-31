<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Controller;

use App\AccessControl\Application\AccessControlSummary;
use App\AccessControl\Domain\PermissionName;
use App\Audit\Application\AuditSummary;
use App\Identity\Application\IdentitySummary;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    #[IsGranted(PermissionName::DashboardView->value)]
    public function __invoke(IdentitySummary $identity, AccessControlSummary $accessControl, AuditSummary $audit): Response
    {
        $canViewAudits = $this->isGranted(PermissionName::AuditsView->value);

        return $this->render('admin/dashboard/index.html.twig', [
            'canViewAudits' => $canViewAudits,
            'usersCount' => $identity->countUsers(),
            'rolesCount' => $accessControl->countRoles(),
            'auditsCount' => $canViewAudits ? $audit->countLogs() : null,
            'recentAudits' => $canViewAudits ? $audit->recent() : [],
        ]);
    }
}
