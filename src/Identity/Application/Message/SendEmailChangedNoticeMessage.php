<?php

declare(strict_types=1);

namespace App\Identity\Application\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('transactional')]
final readonly class SendEmailChangedNoticeMessage
{
    public function __construct(public string $previousEmail)
    {
    }
}
