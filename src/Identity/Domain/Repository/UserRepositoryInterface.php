<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Entity\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findOneByEmail(string $email): ?User;

    public function save(User $user, bool $flush = true): void;

    public function remove(User $user, bool $flush = true): void;

    /**
     * Deve ser chamado dentro de uma transação.
     */
    public function countOtherActiveAdministrators(User $user): int;
}
