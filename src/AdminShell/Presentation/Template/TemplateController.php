<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Template;

use App\AccessControl\Domain\PermissionName;
use App\Shared\Presentation\Toast\Toaster;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Catálogo de componentes de UI. Pode ser removido em projetos derivados.
 */
final class TemplateController extends AbstractController
{
    public function __construct(
        private readonly Toaster $toaster,
    ) {
    }

    #[Route('/admin/template', name: 'admin_template', methods: ['GET', 'POST'])]
    #[IsGranted(PermissionName::TemplateView->value)]
    public function __invoke(Request $request): Response
    {
        $form = $this->createForm(TemplateDemoFormType::class, ['active' => true, 'volume' => 40, 'tags' => ['design']]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->toaster->success('Formulário de demonstração enviado.');

            return $this->redirectToRoute('admin_template', ['_fragment' => 'exemplos']);
        }

        return $this->render('admin/template/index.html.twig', [
            'form' => $form,
            'page' => max(1, min(12, $request->query->getInt('page', 4))),
        ]);
    }
}
