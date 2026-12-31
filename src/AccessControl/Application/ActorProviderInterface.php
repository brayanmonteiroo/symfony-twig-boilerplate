<?php

declare(strict_types=1);

namespace App\AccessControl\Application;

use App\AccessControl\Application\Dto\Actor;

/**
 * Implementado pelo módulo dono dos usuários.
 */
interface ActorProviderInterface
{
    public function current(): Actor;
}
