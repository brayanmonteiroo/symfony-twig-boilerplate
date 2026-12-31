<?php

declare(strict_types=1);

namespace App\AdminShell\Presentation\Template;

use App\AccessControl\Domain\PermissionName;
use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Application\TopicAuthorizerInterface;

final readonly class DemoTopicAuthorizer implements TopicAuthorizerInterface
{
    public const string TOPIC = 'template/demo';

    public function pattern(): string
    {
        return self::TOPIC;
    }

    public function allows(Subscriber $subscriber, array $params): bool
    {
        return $subscriber->can(PermissionName::TemplateView->value);
    }

    public function hasPresence(): bool
    {
        return true;
    }
}
