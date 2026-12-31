<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\Subscriber;

interface SubscriberProviderInterface
{
    public function current(): ?Subscriber;
}
