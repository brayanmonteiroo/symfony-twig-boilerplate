<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller;

use App\Identity\Application\UseCase\ConfirmEmail;
use App\Identity\Application\UseCase\ConfirmEmailChange;
use App\Identity\Domain\Exception\InvalidEmailVerification;
use App\Shared\Presentation\Toast\Toaster;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class VerifyEmailController extends AbstractController
{
    public function __construct(
        private readonly Toaster $toaster,
    ) {
    }

    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, ConfirmEmail $confirmEmail): Response
    {
        $id = $request->query->get('id');
        if (!\is_string($id) || !ctype_digit($id) || \strlen($id) > 9) {
            return $this->redirectToRoute('app_login');
        }

        try {
            if ($confirmEmail((int) $id, $request->getUri())) {
                $this->toaster->success('E-mail verificado com sucesso.');
            }
        } catch (InvalidEmailVerification $e) {
            $this->toaster->danger($e->getMessage());
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route('/verify/email/change', name: 'app_confirm_email_change', methods: ['GET'])]
    public function confirmEmailChange(Request $request, ConfirmEmailChange $confirm): Response
    {
        $id = $request->query->get('id');
        if (!\is_string($id) || !ctype_digit($id) || \strlen($id) > 9) {
            return $this->redirectToRoute('app_login');
        }

        try {
            $confirm((int) $id, $request->getUri());
            $this->toaster->success('E-mail alterado com sucesso.');
        } catch (InvalidEmailVerification $e) {
            $this->toaster->danger($e->getMessage());
        }

        return $this->redirectToRoute('admin_profile');
    }
}
