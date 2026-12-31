<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231005407 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Alinha o schema do Messenger Monitor e índices ao mapeamento atual';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX zenstruck_messenger_monitor_processed_messages_type_idx');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER description TYPE TEXT');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER wait_time TYPE BIGINT');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER handle_time TYPE BIGINT');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER memory_usage TYPE BIGINT');
        $this->addSql('ALTER TABLE messenger_processed_messages RENAME COLUMN type TO message_type');
        $this->addSql('CREATE INDEX idx_processed_message_type ON messenger_processed_messages (message_type)');
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_transport_idx RENAME TO idx_processed_transport
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_dispatched_at_id RENAME TO idx_processed_dispatched_at
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_finished_at_idx RENAME TO idx_processed_finished_at
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_tags_idx RENAME TO idx_processed_tags
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_run_id_idx RENAME TO idx_processed_run_id
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_causation_id_idx RENAME TO idx_processed_causation_id
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_message_id_idx RENAME TO IDX_957F7193537A1329
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX zenstruck_messenger_monitor_processed_messages_correlation_id_i RENAME TO IDX_957F71939924E382
        SQL);
        $this->addSql('ALTER INDEX idx_1fba2578d60322ac RENAME TO IDX_1FBA94E6D60322AC');
        $this->addSql('ALTER INDEX idx_1fba2578fed90cca RENAME TO IDX_1FBA94E6FED90CCA');
        $this->addSql('DROP INDEX idx_75ea56e0fb7336f0');
        $this->addSql('DROP INDEX idx_75ea56e0e3bd61ce');
        $this->addSql('DROP INDEX idx_75ea56e016ba31db');
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (
                queue_name, available_at, delivered_at,
                id
            )
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750');
        $this->addSql('CREATE INDEX idx_75ea56e0fb7336f0 ON messenger_messages (queue_name)');
        $this->addSql('CREATE INDEX idx_75ea56e0e3bd61ce ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX idx_75ea56e016ba31db ON messenger_messages (delivered_at)');
        $this->addSql('DROP INDEX idx_processed_message_type');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER description TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER wait_time TYPE INT');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER handle_time TYPE INT');
        $this->addSql('ALTER TABLE messenger_processed_messages ALTER memory_usage TYPE INT');
        $this->addSql('ALTER TABLE messenger_processed_messages RENAME COLUMN message_type TO type');
        $this->addSql(<<<'SQL'
            CREATE INDEX zenstruck_messenger_monitor_processed_messages_type_idx ON messenger_processed_messages (type)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_957f7193537a1329 RENAME TO zenstruck_messenger_monitor_processed_messages_message_id_idx
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_processed_run_id RENAME TO zenstruck_messenger_monitor_processed_messages_run_id_idx
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_processed_tags RENAME TO zenstruck_messenger_monitor_processed_messages_tags_idx
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_processed_finished_at RENAME TO zenstruck_messenger_monitor_processed_messages_finished_at_idx
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_processed_dispatched_at RENAME TO zenstruck_messenger_monitor_processed_messages_dispatched_at_id
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_processed_transport RENAME TO zenstruck_messenger_monitor_processed_messages_transport_idx
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_processed_causation_id RENAME TO zenstruck_messenger_monitor_processed_messages_causation_id_idx
        SQL);
        $this->addSql(<<<'SQL'
            ALTER INDEX idx_957f71939924e382 RENAME TO zenstruck_messenger_monitor_processed_messages_correlation_id_i
        SQL);
        $this->addSql('ALTER INDEX idx_1fba94e6fed90cca RENAME TO idx_1fba2578fed90cca');
        $this->addSql('ALTER INDEX idx_1fba94e6d60322ac RENAME TO idx_1fba2578d60322ac');
    }
}
