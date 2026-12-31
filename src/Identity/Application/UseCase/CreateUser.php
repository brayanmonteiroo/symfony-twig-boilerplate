<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Application\RoleDirectory;
use App\Audit\Application\AuditRecorder;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\EmailVerifier;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class CreateUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private RoleDirectory $roles,
        private PrivilegeGuard $guard,
        private UserPasswordHasherInterface $passwordHasher,
        private EmailVerifier $emailVerifier,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(UserInput $input, Actor $actor): User
    {
        $roles = $this->roles->findByIds($input->userRoles);
        $this->guard->assertCanGrant($actor, $roles);

        $user = (new User())
            ->setName($input->name)
            ->setEmail($input->email)
            ->setIsActive($input->isActive)
            ->setIsVerified($input->isVerified)
            ->syncRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, (string) $input->plainPassword));

        $this->transaction->run(function () use ($user, $input): void {
            $this->users->save($user);
            $this->audit->record('create', 'User', $user->getId(), [
                'email' => $user->getEmail(),
                'roles' => $user->getRoleNames(),
                'active' => $user->isActive(),
                'verified' => $user->isVerified(),
            ]);

            if ($input->sendVerification) {
                $this->emailVerifier->queueVerification($user);
            }
        });

        return $user;
    }
}
