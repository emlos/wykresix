<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219120000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD COLUMN two_factor_enabled BOOLEAN DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE app_user ADD COLUMN trusted_token_version INTEGER DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user DROP COLUMN trusted_token_version');
        $this->addSql('ALTER TABLE app_user DROP COLUMN two_factor_enabled');
    }
}
