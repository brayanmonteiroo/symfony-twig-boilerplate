<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231021915 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Outbox de eventos de tempo real';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE realtime_outbox (id VARCHAR(32) NOT NULL, topics JSON NOT NULL, payload TEXT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, delivered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, attempts INT DEFAULT 0 NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_realtime_outbox_pending ON realtime_outbox (delivered_at, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE realtime_outbox');
    }
}
