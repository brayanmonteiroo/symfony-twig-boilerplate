<?php

declare(strict_types=1);

namespace App\Realtime\Application\Dto;

final readonly class RealtimeEvent
{
    public const string STREAM = 'realtime.stream';
    public const string RECONNECT = 'realtime.reconnect';

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public string $type,
        public array $data = [],
        public int $version = 1,
    ) {
    }

    /**
     * Evento que aparece como toast em qualquer página do usuário.
     *
     * @param 'success'|'danger'|'warning'|'info' $variant
     */
    public static function notice(string $type, string $message, string $variant = 'info'): self
    {
        return new self($type, ['notice' => $message, 'noticeVariant' => $variant]);
    }
}
