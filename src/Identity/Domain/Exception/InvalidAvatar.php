<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

final class InvalidAvatar extends \DomainException
{
    public function __construct(string $message = 'Envie uma imagem JPEG, PNG ou WebP válida, com até 2 MB.')
    {
        parent::__construct($message);
    }
}
