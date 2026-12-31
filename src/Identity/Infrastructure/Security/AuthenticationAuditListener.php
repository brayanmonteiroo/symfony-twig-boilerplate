<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Audit\Application\AuditRecorder;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Scheb\TwoFactorBundle\Security\Authentication\Token\TwoFactorTokenInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\FormLoginAuthenticator;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

final readonly class AuthenticationAuditListener
{
    public function __construct(
        private AuditRecorder $audit,
        private UserRepositoryInterface $users,
    ) {
    }

    #[AsEventListener]
    public function onSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User || $event->getAuthenticatedToken() instanceof TwoFactorTokenInterface) {
            return;
        }

        $this->audit->record('login', 'User', $user->getId(), ['ip' => $event->getRequest()->getClientIp()], $user->getEmail());
    }

    #[AsEventListener]
    public function onFailure(LoginFailureEvent $event): void
    {
        if ($event->getException() instanceof TooManyLoginAttemptsAuthenticationException) {
            return;
        }

        $request = $event->getRequest();
        if ($event->getAuthenticator() instanceof FormLoginAuthenticator) {
            $email = $request->request->all()['email'] ?? null;
            $user = \is_string($email) && \strlen($email) <= 180 ? $this->users->findOneByEmail($email) : null;
            $step = 'password';
        } else {
            $user = $event->getPassport()?->getUser();
            $step = '2fa';
        }

        $user = $user instanceof User ? $user : null;
        $this->audit->record('login_failed', 'User', $user?->getId(), ['ip' => $request->getClientIp(), 'step' => $step], $user?->getEmail());
    }

    #[AsEventListener]
    public function onLogout(LogoutEvent $event): void
    {
        $user = $event->getToken()?->getUser();
        if ($user instanceof User) {
            $this->audit->record('logout', 'User', $user->getId(), ['ip' => $event->getRequest()->getClientIp()], $user->getEmail());
        }
    }
}
