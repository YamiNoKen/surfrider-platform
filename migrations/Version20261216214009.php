<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216214009 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE company (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, sector VARCHAR(100) DEFAULT NULL, city VARCHAR(100) NOT NULL, website VARCHAR(255) DEFAULT NULL, logo_path VARCHAR(255) DEFAULT NULL, verified TINYINT DEFAULT 0 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE internship_offer (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(200) NOT NULL, description LONGTEXT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, duration_weeks INT NOT NULL, city VARCHAR(100) NOT NULL, type VARCHAR(30) NOT NULL, nb_students INT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, company_id INT NOT NULL, INDEX IDX_4625DE41979B1AD6 (company_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE internship_offer_skill (internship_offer_id INT NOT NULL, skill_id INT NOT NULL, INDEX IDX_C53FBE6443A61E57 (internship_offer_id), INDEX IDX_C53FBE645585C142 (skill_id), PRIMARY KEY (internship_offer_id, skill_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE skill (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, UNIQUE INDEX UNIQ_SKILL_NAME (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE internship_offer ADD CONSTRAINT FK_4625DE41979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE internship_offer_skill ADD CONSTRAINT FK_C53FBE6443A61E57 FOREIGN KEY (internship_offer_id) REFERENCES internship_offer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE internship_offer_skill ADD CONSTRAINT FK_C53FBE645585C142 FOREIGN KEY (skill_id) REFERENCES skill (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE internship_offer DROP FOREIGN KEY FK_4625DE41979B1AD6');
        $this->addSql('ALTER TABLE internship_offer_skill DROP FOREIGN KEY FK_C53FBE6443A61E57');
        $this->addSql('ALTER TABLE internship_offer_skill DROP FOREIGN KEY FK_C53FBE645585C142');
        $this->addSql('DROP TABLE company');
        $this->addSql('DROP TABLE internship_offer');
        $this->addSql('DROP TABLE internship_offer_skill');
        $this->addSql('DROP TABLE skill');
    }
}
