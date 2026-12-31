<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\AccessControl\Application\RoleDirectory;
use App\Audit\Application\AuditRecorder;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\EmailVerifier;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UpdateUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private RoleDirectory $roles,
        private UserPasswordHasherInterface $passwordHasher,
        private EmailVerifier $emailVerifier,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(User $user, UserInput $input): void
    {
        $this->transaction->run(function () use ($user, $input): void {
            $user->setName($input->name)
                ->setEmail($input->email)
                ->setIsActive($input->isActive)
                ->setIsVerified($input->isVerified)
                ->syncRoles($this->roles->findByIds($input->userRoles));

            if (null !== $input->plainPassword && '' !== $input->plainPassword) {
                $user->setPassword($this->passwordHasher->hashPassword($user, $input->plainPassword));
            }

            $this->users->save($user);
            $this->audit->record('update', 'User', $user->getId(), ['email' => $user->getEmail()]);
        });

        if ($input->sendVerification) {
            $this->emailVerifier->queueVerification($user);
        }
    }
}
