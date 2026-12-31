<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\AccessControl\Application\Dto\Actor;
use App\AccessControl\Application\PrivilegeGuard;
use App\AccessControl\Application\RoleDirectory;
use App\AccessControl\Domain\Entity\Role;
use App\AccessControl\Domain\RoleName;
use App\Audit\Application\AuditRecorder;
use App\Identity\Application\Dto\UserInput;
use App\Identity\Application\EmailVerifier;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\AccountRuleViolation;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Application\RealtimePublisherInterface;
use App\Realtime\Application\RealtimeSessions;
use App\Realtime\Domain\Topic;
use App\Shared\Application\TransactionRunnerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UpdateUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private RoleDirectory $roles,
        private PrivilegeGuard $guard,
        private UserPasswordHasherInterface $passwordHasher,
        private EmailVerifier $emailVerifier,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
        private RealtimeSessions $sessions,
        private RealtimePublisherInterface $realtime,
    ) {
    }

    public function __invoke(User $user, UserInput $input, Actor $actor): void
    {
        $this->guard->assertCanManageUser($actor, $user->getUserRoles());
        $roles = $this->roles->findByIds($input->userRoles);
        $this->guard->assertCanGrant($actor, $roles);

        $rolesBefore = $user->getRoleNames();
        $rolesAfter = array_map(static fn (Role $role): string => $role->getName(), $roles);
        sort($rolesAfter);
        $emailBefore = $user->getEmail();
        $emailChanged = strtolower(trim($input->email)) !== $emailBefore;
        $passwordChanged = null !== $input->plainPassword && '' !== $input->plainPassword;

        if ($actor->id === $user->getId()) {
            if ($rolesBefore !== $rolesAfter || !$input->isActive) {
                throw new AccountRuleViolation('Você não pode alterar os próprios papéis nem desativar a própria conta.');
            }
            if ($emailChanged || $passwordChanged) {
                throw new AccountRuleViolation('Altere seu e-mail e sua senha na tela de perfil.');
            }
        }

        $admin = RoleName::Administrator->value;
        $losesAdmin = $user->isActive() && \in_array($admin, $rolesBefore, true)
            && (!$input->isActive || !\in_array($admin, $rolesAfter, true));
        $hash = $passwordChanged ? $this->passwordHasher->hashPassword($user, (string) $input->plainPassword) : null;

        $this->transaction->run(function () use ($user, $input, $roles, $rolesBefore, $rolesAfter, $emailBefore, $emailChanged, $losesAdmin, $hash): void {
            if ($losesAdmin && 0 === $this->users->countOtherActiveAdministrators($user)) {
                throw new AccountRuleViolation('É preciso manter pelo menos um administrador ativo.');
            }

            $payload = ['email' => strtolower(trim($input->email))];
            if ($emailChanged) {
                $payload['email_before'] = $emailBefore;
                $user->setPendingEmail(null);
            }
            if ($rolesBefore !== $rolesAfter) {
                $payload['roles_before'] = $rolesBefore;
                $payload['roles_after'] = $rolesAfter;
            }
            if ($user->isActive() !== $input->isActive) {
                $payload['active'] = $input->isActive;
            }
            if (null !== $hash) {
                $payload['password_reset'] = true;
                $user->setPassword($hash);
            }

            $user->setName($input->name)
                ->setEmail($input->email)
                ->setIsActive($input->isActive)
                ->setIsVerified($input->isVerified)
                ->syncRoles($roles);

            $this->users->save($user);
            $this->audit->record('update', 'User', $user->getId(), $payload);

            if ($rolesBefore !== $rolesAfter) {
                $this->realtime->publish(Topic::user((int) $user->getId()), new RealtimeEvent('identity.roles_changed', [
                    'notice' => 'Suas permissões de acesso foram alteradas.',
                ]));
            }
            if ($rolesBefore !== $rolesAfter || isset($payload['active']) || null !== $hash) {
                $this->sessions->refresh((int) $user->getId());
            }

            if ($input->sendVerification) {
                $this->emailVerifier->queueVerification($user);
            }
        });
    }
}
