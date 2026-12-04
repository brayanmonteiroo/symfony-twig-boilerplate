<?php

declare(strict_types=1);

namespace App\Audit\Presentation\Controller\Admin;

use App\AccessControl\Domain\PermissionName;
use App\Audit\Infrastructure\Persistence\AuditLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/audits')]
final class AuditController extends AbstractController
{
    public function __construct(
        private readonly AuditLogRepository $auditLogRepository,
    ) {
    }

    #[Route('', name: 'admin_audits_index', methods: ['GET'])]
    #[IsGranted(PermissionName::AuditsView->value)]
    public function index(Request $request): Response
    {
        $q = $request->query->getString('q') ?: null;
        $action = $request->query->getString('action') ?: null;

        return $this->render('admin/audits/index.html.twig', [
            'audits' => $this->auditLogRepository->search($q, $action),
            'q' => $q ?? '',
            'action' => $action ?? '',
        ]);
    }
}
