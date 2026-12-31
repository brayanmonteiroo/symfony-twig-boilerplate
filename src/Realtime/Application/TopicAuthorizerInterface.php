<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\Subscriber;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Implemente em cada módulo para liberar os tópicos dele.
 */
#[AutoconfigureTag(self::TAG)]
interface TopicAuthorizerInterface
{
    public const string TAG = 'app.realtime.topic_authorizer';

    /**
     * Padrão com parâmetros entre chaves, por exemplo "orders/{id}/items".
     */
    public function pattern(): string;

    /**
     * @param array<string, string> $params
     */
    public function allows(Subscriber $subscriber, array $params): bool;

    /**
     * Se ativo, assinantes veem quem mais está no tópico.
     */
    public function hasPresence(): bool;
}
