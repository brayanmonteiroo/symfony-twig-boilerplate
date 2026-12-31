<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

final class InvalidTotpCode extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Código inválido. Tente novamente.');
    }
}
