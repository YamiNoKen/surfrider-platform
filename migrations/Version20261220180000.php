<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the LinkedIn and GitHub profile links defined in the StageHub UML.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile ADD linkedin VARCHAR(255) DEFAULT NULL, ADD github VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile DROP linkedin, DROP github');
    }
}
