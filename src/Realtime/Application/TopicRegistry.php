<?php

declare(strict_types=1);

namespace App\Realtime\Application;

use App\Realtime\Application\Dto\Subscriber;
use App\Realtime\Domain\Topic;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class TopicRegistry
{
    /**
     * @param iterable<TopicAuthorizerInterface> $authorizers
     */
    public function __construct(
        #[AutowireIterator(TopicAuthorizerInterface::TAG)]
        private iterable $authorizers,
    ) {
    }

    /**
     * @return TopicAuthorizerInterface|null o autorizador que liberou o acesso
     */
    public function authorize(Subscriber $subscriber, string $topic): ?TopicAuthorizerInterface
    {
        if (!Topic::isValid($topic)) {
            return null;
        }

        foreach ($this->authorizers as $authorizer) {
            $regex = '#^'.preg_replace('/\\\\\{(\w+)\\\\\}/', '(?P<$1>[A-Za-z0-9_-]+)', preg_quote($authorizer->pattern(), '#')).'$#D';
            if (preg_match($regex, $topic, $matches)) {
                return $authorizer->allows($subscriber, array_filter($matches, \is_string(...), \ARRAY_FILTER_USE_KEY)) ? $authorizer : null;
            }
        }

        return null;
    }
}
