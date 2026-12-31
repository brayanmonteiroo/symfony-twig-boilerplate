<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Audit\Application\Message\PurgeAuditLogsMessage;
use App\Audit\Domain\Entity\AuditLog;
use App\Tests\Support\AppTestCase;
use Doctrine\DBAL\Connection;

final class AuditRetentionTest extends AppTestCase
{
    public function testOldAuditLogsArePurgedAndRecentOnesRemain(): void
    {
        $old = new AuditLog('update', 'User', '1', 'old@example.com');
        $recent = new AuditLog('update', 'User', '2', 'recent@example.com');
        $this->em()->persist($old);
        $this->em()->persist($recent);
        $this->em()->flush();

        $db = $this->service(Connection::class);
        $db->executeStatement('UPDATE audit_logs SET created_at = created_at - interval \'400 days\' WHERE id = ?', [$old->getId()]);

        $this->dispatch(new PurgeAuditLogsMessage(365));
        $this->consume();

        self::assertFalse($db->fetchOne('SELECT id FROM audit_logs WHERE id = ?', [$old->getId()]));
        self::assertNotFalse($db->fetchOne('SELECT id FROM audit_logs WHERE id = ?', [$recent->getId()]));
    }

    public function testZeroRetentionKeepsAllAuditLogs(): void
    {
        $log = new AuditLog('login', 'User', '1', 'keep@example.com');
        $this->em()->persist($log);
        $this->em()->flush();

        $db = $this->service(Connection::class);
        $db->executeStatement('UPDATE audit_logs SET created_at = created_at - interval \'400 days\' WHERE id = ?', [$log->getId()]);

        $this->dispatch(new PurgeAuditLogsMessage(0));
        $this->consume();

        self::assertNotFalse($db->fetchOne('SELECT id FROM audit_logs WHERE id = ?', [$log->getId()]));
    }
}
