<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller\Admin;

use App\AccessControl\Domain\PermissionName;
use App\Audit\Application\AuditRecorder;
use App\Identity\Application\EmailVerifier;
use App\Identity\Domain\Entity\User;
use App\Identity\Infrastructure\Persistence\UserRepository;
use App\Identity\Presentation\Form\UserFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
final class UserController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly AuditRecorder $auditRecorder,
        private readonly EmailVerifier $emailVerifier,
    ) {
    }

    #[Route('', name: 'admin_users_index', methods: ['GET'])]
    #[IsGranted(PermissionName::UsersView->value)]
    public function index(Request $request): Response
    {
        $q = $request->query->getString('q') ?: null;
        $activeParam = $request->query->get('active');
        $active = null;
        if ('1' === $activeParam) {
            $active = true;
        } elseif ('0' === $activeParam) {
            $active = false;
        }

        return $this->render('admin/users/index.html.twig', [
            'users' => $this->userRepository->search($q, $active),
            'q' => $q ?? '',
            'active' => $activeParam,
        ]);
    }

    #[Route('/new', name: 'admin_users_new', methods: ['GET', 'POST'])]
    #[IsGranted(PermissionName::UsersCreate->value)]
    public function new(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = new User();
        $form = $this->createForm(UserFormType::class, $user, ['is_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $this->userRepository->save($user);

            if ($form->get('sendVerification')->getData()) {
                $this->emailVerifier->sendVerificationToUser($user);
            }

            $this->auditRecorder->record('create', 'User', $user->getId(), [
                'email' => $user->getEmail(),
            ]);
            $this->addFlash('success', 'Usuário criado.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', [
            'form' => $form,
            'user' => $user,
            'title' => 'Novo usuário',
        ]);
    }

    #[Route('/{id}', name: 'admin_users_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted(PermissionName::UsersShow->value)]
    public function show(User $user): Response
    {
        return $this->render('admin/users/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_users_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(PermissionName::UsersUpdate->value)]
    public function edit(Request $request, User $user, UserPasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(UserFormType::class, $user, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if (\is_string($plainPassword) && '' !== $plainPassword) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            $this->userRepository->save($user);

            if ($form->get('sendVerification')->getData()) {
                $this->emailVerifier->sendVerificationToUser($user);
            }

            $this->auditRecorder->record('update', 'User', $user->getId(), [
                'email' => $user->getEmail(),
            ]);
            $this->addFlash('success', 'Usuário atualizado.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', [
            'form' => $form,
            'user' => $user,
            'title' => 'Editar usuário',
        ]);
    }

    #[Route('/{id}', name: 'admin_users_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(PermissionName::UsersDelete->value)]
    public function delete(Request $request, User $user): Response
    {
        if (!$this->isCsrfTokenValid('delete_user_'.$user->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        /** @var User $current */
        $current = $this->getUser();
        if ($current->getId() === $user->getId()) {
            $this->addFlash('danger', 'Você não pode excluir a própria conta.');

            return $this->redirectToRoute('admin_users_index');
        }

        $id = $user->getId();
        $email = $user->getEmail();
        $this->userRepository->remove($user);
        $this->auditRecorder->record('delete', 'User', $id, ['email' => $email]);
        $this->addFlash('success', 'Usuário excluído.');

        return $this->redirectToRoute('admin_users_index');
    }
}
