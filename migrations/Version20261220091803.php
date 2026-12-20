<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial StageHub schema for users, profiles, companies, applications,
 * agreements, evaluations, notifications and activity logs.
 */
final class Version20261220091803 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the initial StageHub database schema.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE academic_supervisor (id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE activity_log (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(120) NOT NULL, entity_type VARCHAR(120) DEFAULT NULL, entity_id INT DEFAULT NULL, details JSON DEFAULT NULL, created_at DATETIME NOT NULL, actor_id INT NOT NULL, INDEX IDX_ACTIVITY_LOG_CREATED_AT (created_at), INDEX IDX_FD06F64710DAF24A (actor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE administrator (id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, user_type VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE application (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, message LONGTEXT DEFAULT NULL, cv_path VARCHAR(255) DEFAULT NULL, letter_path VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, student_profile_id INT NOT NULL, internship_offer_id INT NOT NULL, INDEX IDX_APPLICATION_STATUS (status), UNIQUE INDEX UNIQ_APPLICATION_STUDENT_OFFER (student_profile_id, internship_offer_id), INDEX IDX_A45BDDC12125FF59 (student_profile_id), INDEX IDX_A45BDDC143A61E57 (internship_offer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE company (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, sector VARCHAR(100) DEFAULT NULL, city VARCHAR(100) NOT NULL, website VARCHAR(255) DEFAULT NULL, logo_path VARCHAR(255) DEFAULT NULL, verified TINYINT DEFAULT 0 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE company_representative (company_id INT DEFAULT NULL, id INT NOT NULL, INDEX IDX_BCF16AD979B1AD6 (company_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE evaluation (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, score INT NOT NULL, comments LONGTEXT DEFAULT NULL, report_path VARCHAR(255) DEFAULT NULL, submitted_at DATETIME NOT NULL, internship_agreement_id INT NOT NULL, author_id INT NOT NULL, INDEX IDX_1323A57579F93F0E (internship_agreement_id), INDEX IDX_1323A575F675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE internship_agreement (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, file_path VARCHAR(255) DEFAULT NULL, signed_at DATETIME DEFAULT NULL, supervisor_id INT NOT NULL, application_id INT NOT NULL, UNIQUE INDEX UNIQ_9CC831663E030ACD (application_id), INDEX IDX_9CC8316619E9AC5F (supervisor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE internship_offer (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(200) NOT NULL, description LONGTEXT DEFAULT NULL, catalog_path VARCHAR(255) DEFAULT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, duration_weeks INT NOT NULL, city VARCHAR(100) NOT NULL, type VARCHAR(30) NOT NULL, nb_students INT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, company_id INT NOT NULL, INDEX IDX_4625DE41979B1AD6 (company_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE internship_offer_skill (internship_offer_id INT NOT NULL, skill_id INT NOT NULL, INDEX IDX_C53FBE6443A61E57 (internship_offer_id), INDEX IDX_C53FBE645585C142 (skill_id), PRIMARY KEY (internship_offer_id, skill_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, message VARCHAR(500) NOT NULL, is_read TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, recipient_id INT NOT NULL, INDEX IDX_NOTIFICATION_RECIPIENT_READ (recipient_id, is_read), INDEX IDX_BF5476CAE92F8F78 (recipient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE skill (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, UNIQUE INDEX UNIQ_SKILL_NAME (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE student_profile (id INT AUTO_INCREMENT NOT NULL, student_number VARCHAR(30) NOT NULL, program VARCHAR(150) NOT NULL, promotion VARCHAR(50) NOT NULL, cv_path VARCHAR(255) DEFAULT NULL, photo_path VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_6C611FF718A6C7D4 (student_number), UNIQUE INDEX UNIQ_6C611FF7A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE student_profile_skill (student_profile_id INT NOT NULL, skill_id INT NOT NULL, INDEX IDX_FC75833B2125FF59 (student_profile_id), INDEX IDX_FC75833B5585C142 (skill_id), PRIMARY KEY (student_profile_id, skill_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE academic_supervisor ADD CONSTRAINT FK_AB71224CBF396750 FOREIGN KEY (id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE activity_log ADD CONSTRAINT FK_FD06F64710DAF24A FOREIGN KEY (actor_id) REFERENCES app_user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE administrator ADD CONSTRAINT FK_58DF0651BF396750 FOREIGN KEY (id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE application ADD CONSTRAINT FK_A45BDDC12125FF59 FOREIGN KEY (student_profile_id) REFERENCES student_profile (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE application ADD CONSTRAINT FK_A45BDDC143A61E57 FOREIGN KEY (internship_offer_id) REFERENCES internship_offer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE company_representative ADD CONSTRAINT FK_BCF16ADBF396750 FOREIGN KEY (id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE company_representative ADD CONSTRAINT FK_BCF16AD979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A57579F93F0E FOREIGN KEY (internship_agreement_id) REFERENCES internship_agreement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A575F675F31B FOREIGN KEY (author_id) REFERENCES app_user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE internship_agreement ADD CONSTRAINT FK_9CC8316619E9AC5F FOREIGN KEY (supervisor_id) REFERENCES academic_supervisor (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE internship_agreement ADD CONSTRAINT FK_9CC831663E030ACD FOREIGN KEY (application_id) REFERENCES application (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE internship_offer ADD CONSTRAINT FK_4625DE41979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE internship_offer_skill ADD CONSTRAINT FK_C53FBE6443A61E57 FOREIGN KEY (internship_offer_id) REFERENCES internship_offer (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE internship_offer_skill ADD CONSTRAINT FK_C53FBE645585C142 FOREIGN KEY (skill_id) REFERENCES skill (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE student_profile ADD CONSTRAINT FK_6C611FF7A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE student_profile_skill ADD CONSTRAINT FK_FC75833B2125FF59 FOREIGN KEY (student_profile_id) REFERENCES student_profile (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE student_profile_skill ADD CONSTRAINT FK_FC75833B5585C142 FOREIGN KEY (skill_id) REFERENCES skill (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE academic_supervisor DROP FOREIGN KEY FK_AB71224CBF396750');
        $this->addSql('ALTER TABLE activity_log DROP FOREIGN KEY FK_FD06F64710DAF24A');
        $this->addSql('ALTER TABLE administrator DROP FOREIGN KEY FK_58DF0651BF396750');
        $this->addSql('ALTER TABLE application DROP FOREIGN KEY FK_A45BDDC12125FF59');
        $this->addSql('ALTER TABLE application DROP FOREIGN KEY FK_A45BDDC143A61E57');
        $this->addSql('ALTER TABLE company_representative DROP FOREIGN KEY FK_BCF16ADBF396750');
        $this->addSql('ALTER TABLE company_representative DROP FOREIGN KEY FK_BCF16AD979B1AD6');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A57579F93F0E');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A575F675F31B');
        $this->addSql('ALTER TABLE internship_agreement DROP FOREIGN KEY FK_9CC8316619E9AC5F');
        $this->addSql('ALTER TABLE internship_agreement DROP FOREIGN KEY FK_9CC831663E030ACD');
        $this->addSql('ALTER TABLE internship_offer DROP FOREIGN KEY FK_4625DE41979B1AD6');
        $this->addSql('ALTER TABLE internship_offer_skill DROP FOREIGN KEY FK_C53FBE6443A61E57');
        $this->addSql('ALTER TABLE internship_offer_skill DROP FOREIGN KEY FK_C53FBE645585C142');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAE92F8F78');
        $this->addSql('ALTER TABLE student_profile DROP FOREIGN KEY FK_6C611FF7A76ED395');
        $this->addSql('ALTER TABLE student_profile_skill DROP FOREIGN KEY FK_FC75833B2125FF59');
        $this->addSql('ALTER TABLE student_profile_skill DROP FOREIGN KEY FK_FC75833B5585C142');
        $this->addSql('DROP TABLE academic_supervisor');
        $this->addSql('DROP TABLE activity_log');
        $this->addSql('DROP TABLE administrator');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE application');
        $this->addSql('DROP TABLE company');
        $this->addSql('DROP TABLE company_representative');
        $this->addSql('DROP TABLE evaluation');
        $this->addSql('DROP TABLE internship_agreement');
        $this->addSql('DROP TABLE internship_offer');
        $this->addSql('DROP TABLE internship_offer_skill');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE skill');
        $this->addSql('DROP TABLE student_profile');
        $this->addSql('DROP TABLE student_profile_skill');
    }
}
