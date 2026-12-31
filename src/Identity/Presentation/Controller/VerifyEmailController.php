<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller;

use App\Identity\Application\UseCase\ConfirmEmail;
use App\Identity\Domain\Exception\InvalidEmailVerification;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class VerifyEmailController extends AbstractController
{
    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, ConfirmEmail $confirmEmail): Response
    {
        $id = $request->query->get('id');
        if (!\is_string($id) || !ctype_digit($id) || \strlen($id) > 9) {
            return $this->redirectToRoute('app_login');
        }

        try {
            if ($confirmEmail((int) $id, $request->getUri())) {
                $this->addFlash('success', 'E-mail verificado com sucesso.');
            }
        } catch (InvalidEmailVerification $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_login');
    }
}
