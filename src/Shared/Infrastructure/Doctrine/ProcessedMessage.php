<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Zenstruck\Messenger\Monitor\History\Model\ProcessedMessage as BaseProcessedMessage;

#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'messenger_processed_messages')]
#[ORM\Index(name: 'idx_processed_message_type', columns: ['message_type'])]
#[ORM\Index(name: 'idx_processed_transport', columns: ['transport'])]
#[ORM\Index(name: 'idx_processed_dispatched_at', columns: ['dispatched_at'])]
#[ORM\Index(name: 'idx_processed_finished_at', columns: ['finished_at'])]
#[ORM\Index(name: 'idx_processed_tags', columns: ['tags'])]
#[ORM\Index(name: 'idx_processed_run_id', columns: ['run_id'])]
#[ORM\Index(name: 'idx_processed_causation_id', columns: ['causation_id'])]
class ProcessedMessage extends BaseProcessedMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function id(): ?int
    {
        return $this->id;
    }
}
