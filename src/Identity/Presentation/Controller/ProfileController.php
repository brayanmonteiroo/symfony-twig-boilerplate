<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller;

use App\Identity\Application\AvatarPath;
use App\Identity\Application\Dto\ProfileInput;
use App\Identity\Application\UseCase\CancelEmailChange;
use App\Identity\Application\UseCase\ChangePassword;
use App\Identity\Application\UseCase\DisableTotp;
use App\Identity\Application\UseCase\EnableTotp;
use App\Identity\Application\UseCase\PrepareTotp;
use App\Identity\Application\UseCase\RegenerateRecoveryCodes;
use App\Identity\Application\UseCase\UpdateProfile;
use App\Identity\Application\UserAvatars;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\InvalidAvatar;
use App\Identity\Domain\Exception\InvalidCurrentPassword;
use App\Identity\Domain\Exception\InvalidTotpCode;
use App\Identity\Presentation\Form\ChangePasswordFormType;
use App\Identity\Presentation\Form\ConfirmPasswordFormType;
use App\Identity\Presentation\Form\ProfileFormType;
use App\Identity\Presentation\Form\TotpEnableFormType;
use App\Shared\Presentation\Toast\Toaster;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/profile')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly Toaster $toaster,
    ) {
    }

    private const string CODES_KEY = 'identity.recovery_codes';

    #[Route('', name: 'admin_profile', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[CurrentUser] User $user, UpdateProfile $updateProfile): Response
    {
        $input = ProfileInput::fromUser($user);
        $form = $this->createForm(ProfileFormType::class, $input, ['has_avatar' => null !== $user->getAvatarPath()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $pending = $updateProfile($user, $input);
                $this->toaster->success($pending ? 'Enviamos um link de confirmação para o novo e-mail.' : 'Perfil atualizado.');

                return $this->redirectToRoute('admin_profile');
            } catch (\DomainException $e) {
                $field = match (true) {
                    $e instanceof InvalidCurrentPassword => 'currentPassword',
                    $e instanceof InvalidAvatar => 'avatar',
                    default => 'email',
                };
                $form->get($field)->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('admin/profile/edit.html.twig', [
            'form' => $form,
            'pendingEmail' => $user->getPendingEmail(),
            'user' => $user,
        ]);
    }

    #[Route('/avatar', name: 'admin_profile_avatar', methods: ['GET'])]
    public function avatar(#[CurrentUser] User $user, UserAvatars $avatars): Response
    {
        $path = $user->getAvatarPath();
        $id = $user->getId();
        $mime = \is_string($path) ? AvatarPath::mimeType($path) : null;
        if (null === $id || !AvatarPath::isOwnedBy($path, $id) || null === $mime) {
            throw $this->createNotFoundException();
        }

        try {
            $stream = $avatars->readStream($user);
            $contents = stream_get_contents($stream);
            fclose($stream);
        } catch (InvalidAvatar) {
            throw $this->createNotFoundException();
        }

        if (!\is_string($contents) || '' === $contents) {
            throw $this->createNotFoundException();
        }

        return new Response($contents, Response::HTTP_OK, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    #[Route('/email/cancel', name: 'admin_profile_email_cancel', methods: ['POST'])]
    public function cancelEmailChange(Request $request, #[CurrentUser] User $user, CancelEmailChange $cancel): Response
    {
        if (!$this->isCsrfTokenValid('cancel_email_change', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $cancel($user);
        $this->toaster->success('Troca de e-mail cancelada.');

        return $this->redirectToRoute('admin_profile');
    }

    #[Route('/password', name: 'admin_profile_password', methods: ['GET', 'POST'])]
    public function password(Request $request, #[CurrentUser] User $user, ChangePassword $changePassword): Response
    {
        $form = $this->createForm(ChangePasswordFormType::class, null, ['require_current' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $changePassword($user, $this->field($form, 'currentPassword'), $this->field($form, 'plainPassword'));
                $this->toaster->success('Senha alterada.');

                return $this->redirectToRoute('admin_profile_password');
            } catch (InvalidCurrentPassword $e) {
                $form->get('currentPassword')->addError(new FormError($e->getMessage()));
            }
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
                try {
                    $codes = $enableTotp($user, $this->field($form, 'code'));
                    $this->toaster->success('Autenticação em dois fatores ativada.');

                    return $this->showRecoveryCodes($request, $codes);
                } catch (InvalidTotpCode $e) {
                    $this->toaster->danger($e->getMessage());
                }
            }
        }

        return $this->render('admin/profile/2fa/index.html.twig', [
            'user' => $user,
            'qrCodeUri' => $qrCodeUri,
            'form' => $form,
            'disableForm' => $this->confirmForm('disable', 'admin_profile_2fa_disable'),
            'regenerateForm' => $this->confirmForm('regenerate', 'admin_profile_2fa_codes'),
        ]);
    }

    #[Route('/2fa/codes', name: 'admin_profile_2fa_codes', methods: ['POST'])]
    public function regenerateCodes(Request $request, #[CurrentUser] User $user, RegenerateRecoveryCodes $regenerate): Response
    {
        $form = $this->confirmForm('regenerate', 'admin_profile_2fa_codes')->handleRequest($request);
        try {
            if ($form->isSubmitted() && $form->isValid()) {
                return $this->showRecoveryCodes($request, $regenerate($user, $this->field($form, 'currentPassword')));
            }
            $this->toaster->danger('Informe sua senha atual.');
        } catch (\DomainException $e) {
            $this->toaster->danger($e->getMessage());
        }

        return $this->redirectToRoute('admin_profile_2fa');
    }

    #[Route('/2fa/disable', name: 'admin_profile_2fa_disable', methods: ['POST'])]
    public function disableTwoFactor(Request $request, #[CurrentUser] User $user, DisableTotp $disableTotp): Response
    {
        $form = $this->confirmForm('disable', 'admin_profile_2fa_disable')->handleRequest($request);
        try {
            if ($form->isSubmitted() && $form->isValid()) {
                $disableTotp($user, $this->field($form, 'currentPassword'));
                $this->toaster->success('Autenticação em dois fatores desativada.');
            } else {
                $this->toaster->danger('Informe sua senha atual.');
            }
        } catch (InvalidCurrentPassword $e) {
            $this->toaster->danger($e->getMessage());
        }

        return $this->redirectToRoute('admin_profile_2fa');
    }

    /**
     * @return FormInterface<array<string, mixed>>
     */
    private function confirmForm(string $name, string $route): FormInterface
    {
        return $this->container->get('form.factory')->createNamed($name, ConfirmPasswordFormType::class, null, ['action' => $this->generateUrl($route)]);
    }

    #[Route('/2fa/codes', name: 'admin_profile_2fa_codes_show', methods: ['GET'])]
    public function recoveryCodes(Request $request): Response
    {
        $codes = $request->getSession()->remove(self::CODES_KEY);
        if (!\is_array($codes)) {
            return $this->redirectToRoute('admin_profile_2fa');
        }

        $response = $this->render('admin/profile/2fa/codes.html.twig', ['codes' => $codes]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /**
     * @param list<string> $codes
     */
    private function showRecoveryCodes(Request $request, array $codes): Response
    {
        $request->getSession()->set(self::CODES_KEY, $codes);

        return $this->redirectToRoute('admin_profile_2fa_codes_show', status: Response::HTTP_SEE_OTHER);
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function field(FormInterface $form, string $name): string
    {
        $value = $form->get($name)->getData();

        return \is_string($value) ? $value : '';
    }
}
