<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\EmailVerifier;
use App\Identity\Domain\Exception\InvalidEmailVerification;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class ConfirmEmailChange
{
    public function __construct(
        private UserRepositoryInterface $users,
        private EmailVerifier $emailVerifier,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(int $userId, string $signedUrl): void
    {
        $user = $this->users->findById($userId);
        $email = $user?->getPendingEmail();
        if (null === $user || null === $email || !$user->isActive()) {
            throw new InvalidEmailVerification('Não há troca de e-mail pendente para este link.');
        }

        $this->emailVerifier->validateEmailChange($signedUrl, $user);
        if (null !== $this->users->findOneByEmail($email)) {
            throw new InvalidEmailVerification('Este e-mail já está em uso.');
        }

        $previous = $user->getEmail();
        $this->transaction->run(function () use ($user, $email, $previous): void {
            $this->users->save($user->setEmail($email)->setPendingEmail(null)->setIsVerified(true));
            $this->audit->record('update', 'User', $user->getId(), ['scope' => 'email', 'email_before' => $previous, 'email' => $email], $email);
            $this->emailVerifier->queueEmailChangedNotice($previous);
        });
    }
}
