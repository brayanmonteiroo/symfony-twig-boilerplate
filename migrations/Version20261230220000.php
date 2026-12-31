<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Amplia users.totp_secret para armazenar o segredo cifrado';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ALTER totp_secret TYPE VARCHAR(512)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ALTER totp_secret TYPE VARCHAR(255)');
    }
}
