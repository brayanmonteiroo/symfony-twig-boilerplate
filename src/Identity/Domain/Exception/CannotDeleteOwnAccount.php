<?php

declare(strict_types=1);

namespace App\Identity\Domain\Exception;

final class CannotDeleteOwnAccount extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Você não pode excluir a própria conta.');
    }
}
