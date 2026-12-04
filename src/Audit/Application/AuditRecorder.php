<?php

declare(strict_types=1);

namespace App\Audit\Application;

use App\Audit\Domain\Entity\AuditLog;
use App\Audit\Infrastructure\Persistence\AuditLogRepository;
use App\Identity\Domain\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;

final class AuditRecorder
{
    public function __construct(
        private readonly AuditLogRepository $auditLogRepository,
        private readonly Security $security,
    ) {
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    public function record(
        string $action,
        string $entityType,
        string|int|null $entityId = null,
        ?array $payload = null,
        ?string $actorEmail = null,
    ): void {
        if (null === $actorEmail) {
            $user = $this->security->getUser();
            $actorEmail = $user instanceof User ? $user->getEmail() : null;
        }

        $log = new AuditLog(
            action: $action,
            entityType: $entityType,
            entityId: null === $entityId ? null : (string) $entityId,
            actorEmail: $actorEmail,
            payload: $payload,
        );

        $this->auditLogRepository->save($log);
    }
}
