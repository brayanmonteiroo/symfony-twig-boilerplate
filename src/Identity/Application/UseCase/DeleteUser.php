<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Domain\RoleName;
use App\Audit\Application\AuditRecorder;
use App\Identity\Application\UserAvatars;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\AccountRuleViolation;
use App\Identity\Domain\Exception\CannotDeleteOwnAccount;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Realtime\Application\RealtimeSessions;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class DeleteUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PrivilegeGuard $guard,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
        private RealtimeSessions $sessions,
        private UserAvatars $avatars,
    ) {
    }

    public function __invoke(User $user, Actor $actor): void
    {
        if ($actor->id === $user->getId()) {
            throw new CannotDeleteOwnAccount();
        }
        $this->guard->assertCanManageUser($actor, $user->getUserRoles());

        $avatarPath = $user->getAvatarPath();
        $userId = $user->getId();

        $this->transaction->run(function () use ($user): void {
            if ($user->isActive() && $user->hasRole(RoleName::Administrator->value) && 0 === $this->users->countOtherActiveAdministrators($user)) {
                throw new AccountRuleViolation('É preciso manter pelo menos um administrador ativo.');
            }

            $id = $user->getId();
            $roles = $user->getRoleNames();
            $this->sessions->refresh((int) $id);
            $this->users->remove($user);
            $this->audit->record('delete', 'User', $id, ['email' => $user->getEmail(), 'roles' => $roles]);
        });

        $this->avatars->deleteOwned($avatarPath, $userId);
    }
}
