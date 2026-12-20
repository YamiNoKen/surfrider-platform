<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261217150311 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE application (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, message LONGTEXT DEFAULT NULL, cv_path VARCHAR(255) DEFAULT NULL, cover_letter_path VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, student_profile_id INT NOT NULL, internship_offer_id INT NOT NULL, INDEX IDX_APPLICATION_STATUS (status), UNIQUE INDEX UNIQ_APPLICATION_STUDENT_OFFER (student_profile_id, internship_offer_id), INDEX IDX_A45BDDC12125FF59 (student_profile_id), INDEX IDX_A45BDDC143A61E57 (internship_offer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, message VARCHAR(500) NOT NULL, is_read TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, recipient_id INT NOT NULL, INDEX IDX_NOTIFICATION_RECIPIENT_READ (recipient_id, is_read), INDEX IDX_BF5476CAE92F8F78 (recipient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE student_profile (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(30) DEFAULT NULL, address VARCHAR(255) DEFAULT NULL, city VARCHAR(100) DEFAULT NULL, university VARCHAR(150) DEFAULT NULL, field_of_study VARCHAR(150) DEFAULT NULL, study_level VARCHAR(20) DEFAULT NULL, bio LONGTEXT DEFAULT NULL, photo_path VARCHAR(255) DEFAULT NULL, cv_path VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_STUDENT_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE application ADD CONSTRAINT FK_A45BDDC12125FF59 FOREIGN KEY (student_profile_id) REFERENCES student_profile (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE application ADD CONSTRAINT FK_A45BDDC143A61E57 FOREIGN KEY (internship_offer_id) REFERENCES internship_offer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES student_profile (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE application DROP FOREIGN KEY FK_A45BDDC12125FF59');
        $this->addSql('ALTER TABLE application DROP FOREIGN KEY FK_A45BDDC143A61E57');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAE92F8F78');
        $this->addSql('DROP TABLE application');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE student_profile');
    }
}
