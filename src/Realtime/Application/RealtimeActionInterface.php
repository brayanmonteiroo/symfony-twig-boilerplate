<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\Subscriber;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Ação enviada pelo navegador a POST /realtime/actions/{name}.
 */
#[AutoconfigureTag(self::TAG)]
interface RealtimeActionInterface
{
    public const string TAG = 'app.realtime.action';

    public function name(): string;

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     *
     * @throws \App\Realtime\Domain\Exception\RealtimeDenied
     * @throws \App\Realtime\Domain\Exception\InvalidRealtimeAction
     */
    public function handle(Subscriber $subscriber, array $payload): array;
}
