<?php

declare(strict_types=1);

namespace App\AccessControl\Presentation\Controller\Admin;

use App\AccessControl\Application\Dto\RoleInput;
use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Application\UseCase\CreateRole;
use App\AccessControl\Application\UseCase\DeleteRole;
use App\AccessControl\Application\UseCase\UpdateRole;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\PermissionName;
use App\AccessControl\Presentation\Form\RoleFormType;
use App\Identity\Application\ActorFactory;
use App\Identity\Domain\Entity\User;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/roles')]
final class RoleController extends AbstractController
{
    #[Route('', name: 'admin_roles_index', methods: ['GET'])]
    #[IsGranted(PermissionName::RolesView->value)]
    public function index(): Response
    {
        return $this->render('admin/roles/index.html.twig');
    }

    #[Route('/new', name: 'admin_roles_new', methods: ['GET', 'POST'])]
    #[IsGranted(PermissionName::RolesCreate->value)]
    public function new(Request $request, #[CurrentUser] User $current, CreateRole $createRole): Response
    {
        $input = new RoleInput();
        $form = $this->createForm(RoleFormType::class, $input, ['actor' => ActorFactory::fromUser($current)]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $createRole($input, ActorFactory::fromUser($current));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->redirectToRoute('admin_roles_new');
            }
            $this->addFlash('success', 'Papel criado.');

            return $this->redirectToRoute('admin_roles_index');
        }

        return $this->render('admin/roles/form.html.twig', [
            'form' => $form,
            'readonly' => false,
            'editUrl' => null,
            'title' => 'Novo papel',
        ]);
    }

    #[Route('/{id}', name: 'admin_roles_show', methods: ['GET'], requirements: ['id' => '\d{1,9}'])]
    #[IsGranted(PermissionName::RolesShow->value)]
    public function show(
        #[MapEntity(expr: 'repository.findOneWithRelations(id)')]
        Role $role,
        #[CurrentUser] User $current,
        PrivilegeGuard $guard,
    ): Response {
        $actor = ActorFactory::fromUser($current);

        return $this->render('admin/roles/form.html.twig', [
            'form' => $this->createForm(RoleFormType::class, RoleInput::fromRole($role), ['actor' => $actor, 'readonly' => true]),
            'title' => $role->getLabel(),
            'readonly' => true,
            'editUrl' => $this->isGranted(PermissionName::RolesUpdate->value) && $guard->canManageRole($actor, $role) ? $this->generateUrl('admin_roles_edit', ['id' => $role->getId()]) : null,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_roles_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d{1,9}'])]
    #[IsGranted(PermissionName::RolesUpdate->value)]
    public function edit(
        Request $request,
        #[MapEntity(expr: 'repository.findOneWithRelations(id)')]
        Role $role,
        UpdateRole $updateRole,
        #[CurrentUser] User $current,
        PrivilegeGuard $guard,
    ): Response {
        $actor = ActorFactory::fromUser($current);
        try {
            $guard->assertCanManageRole($actor, $role);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('admin_roles_index');
        }

        $input = RoleInput::fromRole($role);
        $form = $this->createForm(RoleFormType::class, $input, ['actor' => $actor]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $updateRole($role, $input, $actor);
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->redirectToRoute('admin_roles_index');
            }
            $this->addFlash('success', 'Papel atualizado.');

            return $this->redirectToRoute('admin_roles_index');
        }

        return $this->render('admin/roles/form.html.twig', [
            'form' => $form,
            'readonly' => false,
            'editUrl' => null,
            'title' => 'Editar papel',
        ]);
    }

    #[Route('/{id}', name: 'admin_roles_delete', methods: ['POST'], requirements: ['id' => '\d{1,9}'])]
    #[IsGranted(PermissionName::RolesDelete->value)]
    public function delete(Request $request, Role $role, #[CurrentUser] User $current, DeleteRole $deleteRole): Response
    {
        if (!$this->isCsrfTokenValid('delete_role_'.$role->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        try {
            $deleteRole($role, ActorFactory::fromUser($current));
            $this->addFlash('success', 'Papel excluído.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_roles_index');
    }
}
