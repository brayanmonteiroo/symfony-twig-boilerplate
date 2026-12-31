<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\AccessControl\Application\ActorProviderInterface;
use App\AccessControl\Application\Dto\Actor;
use App\Identity\Application\ActorFactory;
use App\Identity\Domain\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class CurrentActorProvider implements ActorProviderInterface
{
    public function __construct(private Security $security)
    {
    }

    public function current(): Actor
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        return ActorFactory::fromUser($user);
    }
}
