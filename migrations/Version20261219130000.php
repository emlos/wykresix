<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219130000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD COLUMN google_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_app_user_google_id ON app_user (google_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_app_user_google_id');
        $this->addSql('ALTER TABLE app_user DROP COLUMN google_id');
    }
}
