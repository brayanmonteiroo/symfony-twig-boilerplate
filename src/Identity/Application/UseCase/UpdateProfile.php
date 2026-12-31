<?php

declare(strict_types=1);

namespace App\Identity\Application\UseCase;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\Dto\ProfileInput;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\TransactionRunnerInterface;

final readonly class UpdateProfile
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AuditRecorder $audit,
        private TransactionRunnerInterface $transaction,
    ) {
    }

    public function __invoke(User $user, ProfileInput $input): void
    {
        $this->transaction->run(function () use ($user, $input): void {
            $this->users->save($user->setName($input->name)->setEmail($input->email));
            $this->audit->record('update', 'User', $user->getId(), ['scope' => 'profile']);
        });
    }
}
