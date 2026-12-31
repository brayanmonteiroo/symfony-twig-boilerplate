<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Realtime;

use App\Identity\Domain\Entity\User;
use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Application\SubscriberProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class CurrentSubscriber implements SubscriberProviderInterface
{
    public function __construct(private Security $security)
    {
    }

    public function current(): ?Subscriber
    {
        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isActive()) {
            return null;
        }

        return new Subscriber((int) $user->getId(), $user->getName(), $user->hasPermission(...));
    }
}
