<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\Dto\ProfileInput;
use App\Identity\Application\EmailVerifier;
use App\Identity\Application\PasswordConfirmation;
use App\Identity\Application\UserAvatars;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Exception\AccountRuleViolation;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final readonly class UpdateProfile
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordConfirmation $confirmation,
        private EmailVerifier $emailVerifier,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
        private UserAvatars $avatars,
        #[Target('email_change')]
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    /**
     * @return bool true quando uma troca de e-mail ficou pendente de confirmação
     */
    public function __invoke(User $user, ProfileInput $input): bool
    {
        $email = strtolower(trim($input->email));
        $emailChanged = $email !== $user->getEmail();

        if ($emailChanged) {
            $this->confirmation->confirm($user, $input->currentPassword);
            if (!$this->limiter->create((string) $user->getId())->consume()->isAccepted()) {
                throw new AccountRuleViolation('Muitos pedidos de troca de e-mail. Tente mais tarde.');
            }
        }

        $previousPath = $user->getAvatarPath();
        $storedPath = null;
        $avatarAction = null;

        try {
            if (null !== $input->avatar) {
                $storedPath = $this->avatars->store($user, $input->avatar);
                $avatarAction = 'updated';
            } elseif ($input->removeAvatar && null !== $previousPath) {
                $avatarAction = 'removed';
            }

            $this->transaction->run(function () use ($user, $input, $email, $emailChanged, $storedPath, $avatarAction): void {
                $payload = ['scope' => 'profile'];
                $user->setName($input->name);
                if ($emailChanged) {
                    $user->setPendingEmail($email);
                    $payload['pending_email'] = $email;
                }
                if ('updated' === $avatarAction) {
                    $user->setAvatarPath($storedPath);
                    $payload['avatar'] = 'updated';
                } elseif ('removed' === $avatarAction) {
                    $user->setAvatarPath(null);
                    $payload['avatar'] = 'removed';
                }
                $this->users->save($user);
                $this->audit->record('update', 'User', $user->getId(), $payload);

                if ($emailChanged) {
                    $this->emailVerifier->queueEmailChange($user);
                }
            });
        } catch (\Throwable $e) {
            if (null !== $storedPath) {
                $this->avatars->deleteOwned($storedPath, $user->getId());
            }

            throw $e;
        }

        if (null !== $avatarAction) {
            $this->avatars->deleteOwned($previousPath, $user->getId());
        }

        return $emailChanged;
    }
}
