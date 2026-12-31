<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

final class InvalidCurrentPassword extends \DomainException
{
    public function __construct(string $message = 'Senha atual incorreta.')
    {
        parent::__construct($message);
    }
}
