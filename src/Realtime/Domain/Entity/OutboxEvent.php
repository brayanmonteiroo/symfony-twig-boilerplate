<?php

declare(strict_types=1);

namespace App\Realtime\Domain\Entity;

use App\Realtime\Infrastructure\Persistence\OutboxRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OutboxRepository::class)]
#[ORM\Table(name: 'realtime_outbox')]
#[ORM\Index(name: 'idx_realtime_outbox_pending', columns: ['delivered_at', 'created_at'])]
class OutboxEvent
{
    #[ORM\Id]
    #[ORM\Column(length: 32)]
    private string $id;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $topics;

    #[ORM\Column(type: Types::TEXT)]
    private string $payload;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deliveredAt = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $attempts = 0;

    /**
     * @param list<string> $topics
     */
    public function __construct(string $id, array $topics, string $payload, \DateTimeImmutable $createdAt)
    {
        $this->id = $id;
        $this->topics = $topics;
        $this->payload = $payload;
        $this->createdAt = $createdAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * @return list<string>
     */
    public function getTopics(): array
    {
        return $this->topics;
    }

    public function getPayload(): string
    {
        return $this->payload;
    }

    public function isDelivered(): bool
    {
        return null !== $this->deliveredAt;
    }

    public function markDelivered(\DateTimeImmutable $at): void
    {
        ++$this->attempts;
        $this->deliveredAt = $at;
    }

    public function markFailed(): void
    {
        ++$this->attempts;
    }
}
