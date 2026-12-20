<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds authenticated accounts, role-specific account tables, agreements,
 * evaluations and audit logging to the existing Iheb-testing-place schema.
 *
 * Existing student identity fields and notifications are migrated to User
 * records instead of being discarded.
 */
final class Version20261220130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Integrate User authentication, agreements, evaluations and activity logs into the existing StageHub schema.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE app_user (
            id INT AUTO_INCREMENT NOT NULL,
            email VARCHAR(180) NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            roles JSON NOT NULL,
            password VARCHAR(255) NOT NULL,
            user_type VARCHAR(255) NOT NULL,
            UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        // Preserve existing student profiles by creating a disabled account for each one.
        // The password hash is for a high-entropy secret that is not stored anywhere.
        // An administrator must set a real password before these legacy accounts can sign in.
        $disabledPasswordHash = '$2y$12$gsUz1AIoz3a87P3wJG4DT.Q3iyKBRlK1EQMb6U5Gn.Og/PbzhN4zi';
        $this->addSql("INSERT INTO app_user (email, first_name, last_name, roles, password, user_type)
            SELECT LOWER(email), first_name, last_name, JSON_ARRAY('ROLE_STUDENT'),
            '{$disabledPasswordHash}', 'user'
            FROM student_profile");

        $this->addSql("ALTER TABLE student_profile
            ADD student_number VARCHAR(30) DEFAULT NULL,
            ADD program VARCHAR(150) DEFAULT NULL,
            ADD promotion VARCHAR(50) DEFAULT NULL,
            ADD user_id INT DEFAULT NULL");

        $this->addSql("UPDATE student_profile sp
            INNER JOIN app_user u ON u.email = LOWER(sp.email)
            SET sp.user_id = u.id");

        $this->addSql("ALTER TABLE student_profile
            MODIFY user_id INT NOT NULL,
            ADD UNIQUE INDEX UNIQ_STUDENT_NUMBER (student_number),
            ADD UNIQUE INDEX UNIQ_6C611FF7A76ED395 (user_id)");

        $this->addSql('ALTER TABLE student_profile DROP INDEX UNIQ_STUDENT_EMAIL');
        $this->addSql('ALTER TABLE student_profile DROP first_name, DROP last_name, DROP email');
        $this->addSql('ALTER TABLE student_profile ADD CONSTRAINT FK_6C611FF7A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');

        // Notifications used to belong to StudentProfile; they now belong to any User role.
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAE92F8F78');
        $this->addSql('UPDATE notification n INNER JOIN student_profile sp ON n.recipient_id = sp.id SET n.recipient_id = sp.user_id');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES app_user (id) ON DELETE CASCADE');

        $this->addSql("CREATE TABLE administrator (
            id INT NOT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE academic_supervisor (
            id INT NOT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE company_representative (
            company_id INT DEFAULT NULL,
            id INT NOT NULL,
            INDEX IDX_BCF16AD979B1AD6 (company_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE activity_log (
            id INT AUTO_INCREMENT NOT NULL,
            action VARCHAR(120) NOT NULL,
            entity_type VARCHAR(120) DEFAULT NULL,
            entity_id INT DEFAULT NULL,
            details JSON DEFAULT NULL,
            created_at DATETIME NOT NULL,
            actor_id INT NOT NULL,
            INDEX IDX_ACTIVITY_LOG_CREATED_AT (created_at),
            INDEX IDX_FD06F64710DAF24A (actor_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE internship_agreement (
            id INT AUTO_INCREMENT NOT NULL,
            status VARCHAR(20) NOT NULL,
            file_path VARCHAR(255) DEFAULT NULL,
            signed_at DATETIME DEFAULT NULL,
            supervisor_id INT NOT NULL,
            application_id INT NOT NULL,
            UNIQUE INDEX UNIQ_9CC831663E030ACD (application_id),
            INDEX IDX_9CC8316619E9AC5F (supervisor_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE evaluation (
            id INT AUTO_INCREMENT NOT NULL,
            type VARCHAR(20) NOT NULL,
            score INT NOT NULL,
            comments LONGTEXT DEFAULT NULL,
            report_path VARCHAR(255) DEFAULT NULL,
            submitted_at DATETIME NOT NULL,
            internship_agreement_id INT NOT NULL,
            author_id INT NOT NULL,
            UNIQUE INDEX UNIQ_EVALUATION_AGREEMENT_TYPE (internship_agreement_id, type),
            INDEX IDX_1323A57579F93F0E (internship_agreement_id),
            INDEX IDX_1323A575F675F31B (author_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE student_profile_skill (
            student_profile_id INT NOT NULL,
            skill_id INT NOT NULL,
            INDEX IDX_FC75833B2125FF59 (student_profile_id),
            INDEX IDX_FC75833B5585C142 (skill_id),
            PRIMARY KEY (student_profile_id, skill_id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB");

        $this->addSql('ALTER TABLE administrator ADD CONSTRAINT FK_58DF0651BF396750 FOREIGN KEY (id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE academic_supervisor ADD CONSTRAINT FK_AB71224CBF396750 FOREIGN KEY (id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE company_representative ADD CONSTRAINT FK_BCF16ADBF396750 FOREIGN KEY (id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE company_representative ADD CONSTRAINT FK_BCF16AD979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE activity_log ADD CONSTRAINT FK_FD06F64710DAF24A FOREIGN KEY (actor_id) REFERENCES app_user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE internship_agreement ADD CONSTRAINT FK_9CC8316619E9AC5F FOREIGN KEY (supervisor_id) REFERENCES academic_supervisor (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE internship_agreement ADD CONSTRAINT FK_9CC831663E030ACD FOREIGN KEY (application_id) REFERENCES application (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE student_profile_skill ADD CONSTRAINT FK_FC75833B2125FF59 FOREIGN KEY (student_profile_id) REFERENCES student_profile (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE student_profile_skill ADD CONSTRAINT FK_FC75833B5585C142 FOREIGN KEY (skill_id) REFERENCES skill (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A57579F93F0E FOREIGN KEY (internship_agreement_id) REFERENCES internship_agreement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A575F675F31B FOREIGN KEY (author_id) REFERENCES app_user (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        // Notifications for non-student users cannot be mapped back to a profile.
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAE92F8F78');
        $this->addSql('DELETE n FROM notification n LEFT JOIN student_profile sp ON sp.user_id = n.recipient_id WHERE sp.id IS NULL');
        $this->addSql('UPDATE notification n INNER JOIN student_profile sp ON n.recipient_id = sp.user_id SET n.recipient_id = sp.id');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES student_profile (id) ON DELETE CASCADE');

        $this->addSql('ALTER TABLE student_profile DROP FOREIGN KEY FK_6C611FF7A76ED395');
        $this->addSql("ALTER TABLE student_profile
            ADD first_name VARCHAR(80) NOT NULL DEFAULT '',
            ADD last_name VARCHAR(80) NOT NULL DEFAULT '',
            ADD email VARCHAR(180) NOT NULL DEFAULT ''");

        $this->addSql('UPDATE student_profile sp INNER JOIN app_user u ON sp.user_id = u.id SET sp.first_name = u.first_name, sp.last_name = u.last_name, sp.email = u.email');
        $this->addSql('ALTER TABLE student_profile DROP INDEX UNIQ_STUDENT_NUMBER, DROP INDEX UNIQ_6C611FF7A76ED395');
        $this->addSql('ALTER TABLE student_profile DROP user_id, DROP student_number, DROP program, DROP promotion');
        $this->addSql('ALTER TABLE student_profile ADD UNIQUE INDEX UNIQ_STUDENT_EMAIL (email)');

        $this->addSql('DROP TABLE student_profile_skill');
        $this->addSql('DROP TABLE evaluation');
        $this->addSql('DROP TABLE internship_agreement');
        $this->addSql('DROP TABLE activity_log');
        $this->addSql('DROP TABLE company_representative');
        $this->addSql('DROP TABLE academic_supervisor');
        $this->addSql('DROP TABLE administrator');
        $this->addSql('DROP TABLE app_user');
    }
}
