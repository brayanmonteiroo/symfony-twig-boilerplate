<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

interface ResetPasswordRequestRepositoryInterface
{
    public function removeExpiredResetPasswordRequests(): int;
}
