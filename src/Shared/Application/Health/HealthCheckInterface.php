<?php

declare(strict_types=1);

namespace App\Shared\Application\Health;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(self::TAG)]
interface HealthCheckInterface
{
    public const string TAG = 'app.health_check';
    public const string GROUP_APP = 'app';
    public const string GROUP_WORKERS = 'workers';

    public function name(): string;

    public function group(): string;

    /**
     * @throws \Throwable quando a checagem falha; a mensagem vai só para o log
     */
    public function check(): void;
}
