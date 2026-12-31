<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller;

use App\Identity\Application\PasswordReset;
use App\Identity\Application\UseCase\ResetPassword;
use App\Identity\Domain\Exception\InvalidPasswordReset;
use App\Identity\Presentation\Form\ChangePasswordFormType;
use App\Identity\Presentation\Form\ResetPasswordRequestFormType;
use App\Shared\Presentation\Toast\Toaster;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;

#[Route('/reset-password')]
final class ResetPasswordController extends AbstractController
{
    use ResetPasswordControllerTrait;

    public function __construct(
        private readonly Toaster $toaster,
        private readonly PasswordReset $passwordReset,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'app_forgot_password_request')]
    public function request(Request $request): Response
    {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $email */
            $email = $form->get('email')->getData();
            if (!$this->passwordReset->request($email, $request->getClientIp() ?? 'unknown')) {
                $this->toaster->warning('Muitos pedidos de redefinição. Aguarde alguns minutos e tente de novo.');

                return $this->redirectToRoute('app_forgot_password_request');
            }

            return $this->redirectToRoute('app_check_email');
        }

        return $this->render('reset_password/request.html.twig', [
            'requestForm' => $form,
        ]);
    }

    #[Route('/check-email', name: 'app_check_email')]
    public function checkEmail(): Response
    {
        return $this->render('reset_password/check_email.html.twig', [
            'resetToken' => $this->passwordReset->expirationInfo(),
        ]);
    }

    #[Route('/reset/{token}', name: 'app_reset_password')]
    public function reset(Request $request, ResetPassword $resetPassword, ?string $token = null): Response
    {
        if ($token) {
            $this->storeTokenInSession($token);

            return $this->redirectToRoute('app_reset_password');
        }

        $token = $this->getTokenFromSession();
        if (null === $token) {
            throw $this->createNotFoundException('Nenhum token de redefinição encontrado na URL ou na sessão.');
        }

        try {
            $this->passwordReset->validate($token);

            $form = $this->createForm(ChangePasswordFormType::class);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                /** @var string $plainPassword */
                $plainPassword = $form->get('plainPassword')->getData();
                $resetPassword($token, $plainPassword);
                $this->cleanSessionAfterReset();
                $this->toaster->success('Senha redefinida com sucesso. Faça login.');

                return $this->redirectToRoute('app_login');
            }
        } catch (InvalidPasswordReset $e) {
            $this->toaster->danger(\sprintf(
                '%s - %s',
                $this->translator->trans(ResetPasswordExceptionInterface::MESSAGE_PROBLEM_VALIDATE, [], 'ResetPasswordBundle'),
                $this->translator->trans($e->getMessage(), [], 'ResetPasswordBundle'),
            ));

            return $this->redirectToRoute('app_forgot_password_request');
        }

        return $this->render('reset_password/reset.html.twig', [
            'resetForm' => $form,
        ]);
    }
}
