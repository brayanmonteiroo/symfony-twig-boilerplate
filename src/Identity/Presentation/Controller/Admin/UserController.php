<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller\Admin;

use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Domain\PermissionName;
use App\Identity\Application\ActorFactory;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\UseCase\CreateUser;
use App\Identity\Application\UseCase\DeleteUser;
use App\Identity\Application\UseCase\UpdateUser;
use App\Identity\Domain\Entity\User;
use App\Identity\Presentation\Form\UserFormType;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
final class UserController extends AbstractController
{
    #[Route('', name: 'admin_users_index', methods: ['GET'])]
    #[IsGranted(PermissionName::UsersView->value)]
    public function index(): Response
    {
        return $this->render('admin/users/index.html.twig');
    }

    #[Route('/new', name: 'admin_users_new', methods: ['GET', 'POST'])]
    #[IsGranted(PermissionName::UsersCreate->value)]
    public function new(Request $request, #[CurrentUser] User $current, CreateUser $createUser): Response
    {
        $input = new UserInput();
        $form = $this->createForm(UserFormType::class, $input, ['is_edit' => false, 'actor' => ActorFactory::fromUser($current)]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $createUser($input, ActorFactory::fromUser($current));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->redirectToRoute('admin_users_new');
            }
            $this->addFlash('success', 'Usuário criado.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', [
            'form' => $form,
            'title' => 'Novo usuário',
        ]);
    }

    #[Route('/{id}', name: 'admin_users_show', methods: ['GET'], requirements: ['id' => '\d{1,9}'])]
    #[IsGranted(PermissionName::UsersShow->value)]
    public function show(
        #[MapEntity(expr: 'repository.findOneWithRelations(id)')]
        User $user,
    ): Response {
        return $this->render('admin/users/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_users_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d{1,9}'])]
    #[IsGranted(PermissionName::UsersUpdate->value)]
    public function edit(
        Request $request,
        #[MapEntity(expr: 'repository.findOneWithPermissions(id)')]
        User $user,
        UpdateUser $updateUser,
        #[CurrentUser] User $current,
        PrivilegeGuard $guard,
    ): Response {
        $actor = ActorFactory::fromUser($current);
        try {
            $guard->assertCanManageUser($actor, $user->getUserRoles());
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('admin_users_index');
        }

        $input = UserInput::fromUser($user);
        $form = $this->createForm(UserFormType::class, $input, ['is_edit' => true, 'actor' => $actor]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $updateUser($user, $input, $actor);
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->redirectToRoute('admin_users_index');
            }
            $this->addFlash('success', 'Usuário atualizado.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', [
            'form' => $form,
            'title' => 'Editar usuário',
        ]);
    }

    #[Route('/{id}', name: 'admin_users_delete', methods: ['POST'], requirements: ['id' => '\d{1,9}'])]
    #[IsGranted(PermissionName::UsersDelete->value)]
    public function delete(Request $request, User $user, #[CurrentUser] User $current, DeleteUser $deleteUser): Response
    {
        if (!$this->isCsrfTokenValid('delete_user_'.$user->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        try {
            $deleteUser($user, ActorFactory::fromUser($current));
            $this->addFlash('success', 'Usuário excluído.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_users_index');
    }
}
