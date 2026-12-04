<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller;

use App\Audit\Application\AuditRecorder;
use App\Identity\Domain\Entity\User;
use App\Identity\Presentation\Form\ChangePasswordFormType;
use App\Identity\Presentation\Form\ProfileFormType;
use App\Identity\Presentation\Form\TotpEnableFormType;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/profile')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AuditRecorder $auditRecorder,
    ) {
    }

    #[Route('', name: 'admin_profile', methods: ['GET', 'POST'])]
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->auditRecorder->record('update', 'User', $user->getId(), [
                'scope' => 'profile',
            ]);
            $this->addFlash('success', 'Perfil atualizado.');

            return $this->redirectToRoute('admin_profile');
        }

        return $this->render('admin/profile/edit.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/password', name: 'admin_profile_password', methods: ['GET', 'POST'])]
    public function password(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $this->entityManager->flush();
            $this->auditRecorder->record('update', 'User', $user->getId(), [
                'scope' => 'password',
            ]);
            $this->addFlash('success', 'Senha alterada.');

            return $this->redirectToRoute('admin_profile_password');
        }

        return $this->render('admin/profile/password.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/2fa', name: 'admin_profile_2fa', methods: ['GET', 'POST'])]
    public function twoFactor(Request $request, TotpAuthenticatorInterface $totpAuthenticator): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $qrCodeUri = null;
        $form = $this->createForm(TotpEnableFormType::class);

        if (!$user->isTotpEnabled()) {
            if (null === $user->getTotpSecret()) {
                $user->setTotpSecret($totpAuthenticator->generateSecret());
                $this->entityManager->flush();
            }

            $qrCodeUri = $totpAuthenticator->getQRContent($user);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                /** @var string $code */
                $code = $form->get('code')->getData();
                if (!$totpAuthenticator->checkCode($user, $code)) {
                    $this->addFlash('danger', 'Código inválido. Tente novamente.');
                } else {
                    $user->setIsTotpEnabled(true);
                    $this->entityManager->flush();
                    $this->auditRecorder->record('update', 'User', $user->getId(), [
                        'scope' => '2fa_enable',
                    ]);
                    $this->addFlash('success', 'Autenticação em dois fatores ativada.');

                    return $this->redirectToRoute('admin_profile_2fa');
                }
            }
        }

        return $this->render('admin/profile/2fa/index.html.twig', [
            'user' => $user,
            'qrCodeUri' => $qrCodeUri,
            'form' => $form,
        ]);
    }

    #[Route('/2fa/disable', name: 'admin_profile_2fa_disable', methods: ['POST'])]
    public function disableTwoFactor(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isCsrfTokenValid('disable_2fa', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $user->setIsTotpEnabled(false);
        $user->setTotpSecret(null);
        $this->entityManager->flush();
        $this->auditRecorder->record('update', 'User', $user->getId(), [
            'scope' => '2fa_disable',
        ]);
        $this->addFlash('success', 'Autenticação em dois fatores desativada.');

        return $this->redirectToRoute('admin_profile_2fa');
    }
}
