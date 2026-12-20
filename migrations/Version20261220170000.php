<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename legacy pending applications to submitted, and keep the specification status vocabulary consistent.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE application SET status = 'submitted' WHERE status = 'pending'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE application SET status = 'pending' WHERE status = 'submitted'");
    }
}
