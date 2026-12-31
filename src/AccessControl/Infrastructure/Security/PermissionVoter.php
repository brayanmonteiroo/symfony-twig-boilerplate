<?php

declare(strict_types=1);

namespace App\AccessControl\Infrastructure\Security;

use App\AccessControl\Domain\PermissionHolderInterface;
use App\AccessControl\Domain\PermissionName;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, mixed>
 */
final class PermissionVoter extends Voter
{
    public function supportsAttribute(string $attribute): bool
    {
        return null !== PermissionName::tryFrom($attribute);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->supportsAttribute($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof PermissionHolderInterface) {
            return false;
        }

        if (!$user->isActive()) {
            return false;
        }

        return $user->hasPermission($attribute);
    }
}
