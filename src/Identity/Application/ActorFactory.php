<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\AccessControl\Application\Dto\Actor;
use App\Identity\Domain\Entity\User;

final class ActorFactory
{
    public static function fromUser(User $user): Actor
    {
        return Actor::user((int) $user->getId(), $user->getUserRoles());
    }
}
