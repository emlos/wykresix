<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208152724 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the series table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE series (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, unit VARCHAR(50) NOT NULL, name VARCHAR(100) DEFAULT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_3A10012DA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_3A10012DA76ED395 ON series (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE series');
    }
}
