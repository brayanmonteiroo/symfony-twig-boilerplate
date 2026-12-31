<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller;

use App\Identity\Application\Dto\ProfileInput;
use App\Identity\Application\UseCase\ChangePassword;
use App\Identity\Application\UseCase\DisableTotp;
use App\Identity\Application\UseCase\EnableTotp;
use App\Identity\Application\UseCase\PrepareTotp;
use App\Identity\Application\UseCase\UpdateProfile;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidTotpCode;
use App\Identity\Presentation\Form\ChangePasswordFormType;
use App\Identity\Presentation\Form\ProfileFormType;
use App\Identity\Presentation\Form\TotpEnableFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/profile')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProfileController extends AbstractController
{
    #[Route('', name: 'admin_profile', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[CurrentUser] User $user, UpdateProfile $updateProfile): Response
    {
        $input = ProfileInput::fromUser($user);
        $form = $this->createForm(ProfileFormType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $updateProfile($user, $input);
            $this->addFlash('success', 'Perfil atualizado.');

            return $this->redirectToRoute('admin_profile');
        }

        return $this->render('admin/profile/edit.html.twig', ['form' => $form]);
    }

    #[Route('/password', name: 'admin_profile_password', methods: ['GET', 'POST'])]
    public function password(Request $request, #[CurrentUser] User $user, ChangePassword $changePassword): Response
    {
        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            $changePassword($user, $plainPassword);
            $this->addFlash('success', 'Senha alterada.');

            return $this->redirectToRoute('admin_profile_password');
        }

        return $this->render('admin/profile/password.html.twig', ['form' => $form]);
    }

    #[Route('/2fa', name: 'admin_profile_2fa', methods: ['GET', 'POST'])]
    public function twoFactor(Request $request, #[CurrentUser] User $user, PrepareTotp $prepareTotp, EnableTotp $enableTotp): Response
    {
        $qrCodeUri = $prepareTotp($user);
        $form = $this->createForm(TotpEnableFormType::class);

        if (null !== $qrCodeUri) {
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                /** @var string $code */
                $code = $form->get('code')->getData();
                try {
                    $enableTotp($user, $code);
                    $this->addFlash('success', 'Autenticação em dois fatores ativada.');

                    return $this->redirectToRoute('admin_profile_2fa');
                } catch (InvalidTotpCode $e) {
                    $this->addFlash('danger', $e->getMessage());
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
    public function disableTwoFactor(Request $request, #[CurrentUser] User $user, DisableTotp $disableTotp): Response
    {
        if (!$this->isCsrfTokenValid('disable_2fa', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $disableTotp($user);
        $this->addFlash('success', 'Autenticação em dois fatores desativada.');

        return $this->redirectToRoute('admin_profile_2fa');
    }
}
