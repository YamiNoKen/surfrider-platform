<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make offer description optional and add PDF catalog path';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE internship_offer CHANGE description description LONGTEXT DEFAULT NULL, ADD catalog_path VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE internship_offer DROP catalog_path, CHANGE description description LONGTEXT NOT NULL');
    }
}
