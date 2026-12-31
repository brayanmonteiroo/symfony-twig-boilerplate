<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Realtime;

use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Application\TopicAuthorizerInterface;

final readonly class UserTopicAuthorizer implements TopicAuthorizerInterface
{
    public function pattern(): string
    {
        return 'users/{id}';
    }

    public function allows(Subscriber $subscriber, array $params): bool
    {
        return (string) $subscriber->id === $params['id'];
    }

    public function hasPresence(): bool
    {
        return false;
    }
}
