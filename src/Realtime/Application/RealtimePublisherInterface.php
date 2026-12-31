<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\RealtimeEvent;
use App\Realtime\Domain\Topic;

interface RealtimePublisherInterface
{
    /**
     * Grava o evento no outbox, participando da transação atual, e o entrega depois do commit.
     *
     * @param Topic|list<Topic> $topics
     */
    public function publish(Topic|array $topics, RealtimeEvent $event): void;

    /**
     * Entrega imediata, sem garantia. Para sinais descartáveis.
     *
     * @param Topic|list<Topic> $topics
     */
    public function publishEphemeral(Topic|array $topics, RealtimeEvent $event): void;
}
