<?php

declare(strict_types=1);

namespace App\AccessControl\Domain\Exception;

final class RoleInUse extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Não é possível excluir um papel vinculado a usuários.');
    }
}
