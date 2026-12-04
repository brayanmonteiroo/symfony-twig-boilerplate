<?php

declare(strict_types=1);

namespace App\AccessControl\Presentation\Controller\Admin;

use App\AccessControl\Application\PermissionCatalog;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Infrastructure\Persistence\RoleRepository;
use App\AccessControl\Presentation\Form\RoleFormType;
use App\Audit\Application\AuditRecorder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/roles')]
final class RoleController extends AbstractController
{
    public function __construct(
        private readonly RoleRepository $roleRepository,
        private readonly AuditRecorder $auditRecorder,
        private readonly PermissionCatalog $permissionCatalog,
    ) {
    }

    #[Route('', name: 'admin_roles_index', methods: ['GET'])]
    #[IsGranted(PermissionName::RolesView->value)]
    public function index(Request $request): Response
    {
        $q = $request->query->getString('q') ?: null;

        return $this->render('admin/roles/index.html.twig', [
            'roles' => $this->roleRepository->search($q),
            'q' => $q ?? '',
            'catalog' => $this->permissionCatalog->groups(),
        ]);
    }

    #[Route('/new', name: 'admin_roles_new', methods: ['GET', 'POST'])]
    #[IsGranted(PermissionName::RolesCreate->value)]
    public function new(Request $request): Response
    {
        $role = new Role('', '');
        $form = $this->createForm(RoleFormType::class, $role);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->roleRepository->save($role);
            $this->auditRecorder->record('create', 'Role', $role->getId(), [
                'name' => $role->getName(),
            ]);
            $this->addFlash('success', 'Papel criado.');

            return $this->redirectToRoute('admin_roles_index');
        }

        return $this->render('admin/roles/form.html.twig', [
            'form' => $form,
            'role' => $role,
            'title' => 'Novo papel',
            'catalog' => $this->permissionCatalog->groups(),
        ]);
    }

    #[Route('/{id}', name: 'admin_roles_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted(PermissionName::RolesShow->value)]
    public function show(Role $role): Response
    {
        return $this->render('admin/roles/show.html.twig', [
            'role' => $role,
            'catalog' => $this->permissionCatalog->groups(),
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_roles_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(PermissionName::RolesUpdate->value)]
    public function edit(Request $request, Role $role): Response
    {
        $form = $this->createForm(RoleFormType::class, $role);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->roleRepository->save($role);
            $this->auditRecorder->record('update', 'Role', $role->getId(), [
                'name' => $role->getName(),
                'permissions' => array_map(
                    static fn ($p) => $p->getName(),
                    $role->getPermissions()->toArray(),
                ),
            ]);
            $this->addFlash('success', 'Papel atualizado.');

            return $this->redirectToRoute('admin_roles_index');
        }

        return $this->render('admin/roles/form.html.twig', [
            'form' => $form,
            'role' => $role,
            'title' => 'Editar papel',
            'catalog' => $this->permissionCatalog->groups(),
        ]);
    }

    #[Route('/{id}', name: 'admin_roles_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(PermissionName::RolesDelete->value)]
    public function delete(Request $request, Role $role): Response
    {
        if (!$this->isCsrfTokenValid('delete_role_'.$role->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        if ($role->getUsers()->count() > 0) {
            $this->addFlash('danger', 'Não é possível excluir um papel vinculado a usuários.');

            return $this->redirectToRoute('admin_roles_index');
        }

        $id = $role->getId();
        $name = $role->getName();
        $this->roleRepository->remove($role);
        $this->auditRecorder->record('delete', 'Role', $id, ['name' => $name]);
        $this->addFlash('success', 'Papel excluído.');

        return $this->redirectToRoute('admin_roles_index');
    }
}
