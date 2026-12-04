<?php

declare(strict_types=1);

namespace App\Audit\Presentation\Controller\Admin;

use App\AccessControl\Domain\PermissionName;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/audits')]
final class AuditController extends AbstractController
{
    #[Route('', name: 'admin_audits_index', methods: ['GET'])]
    #[IsGranted(PermissionName::AuditsView->value)]
    public function index(): Response
    {
        return $this->render('admin/audits/index.html.twig');
    }
}
