<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231014309 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Troca de e-mail pendente, códigos de recuperação e índices de busca';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_audit_action_created_at ON audit_logs (action, created_at)');
        $this->addSql('ALTER TABLE users ADD pending_email VARCHAR(180) DEFAULT NULL');
        $this->addSql('ALTER TABLE users ADD recovery_codes JSON DEFAULT \'[]\' NOT NULL');
        $this->addSql('CREATE INDEX idx_user_name_id ON users (name, id)');
        $this->addSql('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        $this->addSql('CREATE INDEX idx_trgm_users_email ON users USING gin (LOWER(email) gin_trgm_ops)');
        $this->addSql('CREATE INDEX idx_trgm_users_name ON users USING gin (LOWER(name) gin_trgm_ops)');
        $this->addSql('CREATE INDEX idx_trgm_audit_logs_actor_email ON audit_logs USING gin (LOWER(actor_email) gin_trgm_ops)');
        $this->addSql('CREATE INDEX idx_trgm_audit_logs_entity_type ON audit_logs USING gin (LOWER(entity_type) gin_trgm_ops)');
        $this->addSql('CREATE INDEX idx_trgm_audit_logs_entity_id ON audit_logs USING gin (LOWER(entity_id) gin_trgm_ops)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_trgm_users_email');
        $this->addSql('DROP INDEX idx_trgm_users_name');
        $this->addSql('DROP INDEX idx_trgm_audit_logs_actor_email');
        $this->addSql('DROP INDEX idx_trgm_audit_logs_entity_type');
        $this->addSql('DROP INDEX idx_trgm_audit_logs_entity_id');
        $this->addSql('DROP INDEX idx_audit_action_created_at');
        $this->addSql('DROP INDEX idx_user_name_id');
        $this->addSql('ALTER TABLE users DROP pending_email');
        $this->addSql('ALTER TABLE users DROP recovery_codes');
    }
}
