<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250517140810 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE motivation_post (id INT AUTO_INCREMENT NOT NULL, coach_id VARCHAR(50) NOT NULL, content LONGTEXT NOT NULL, video_link VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_B8C828463C105691 (coach_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE motivation_post ADD CONSTRAINT FK_B8C828463C105691 FOREIGN KEY (coach_id) REFERENCES coach (coach_id)
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE prof
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE coach CHANGE id id INT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY program_ibfk_2
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY program_ibfk_1
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program CHANGE description description LONGTEXT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX patient_id ON program
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_92ED77846B899279 ON program (patient_id)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX coach_id ON program
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_92ED77843C105691 ON program (coach_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT program_ibfk_2 FOREIGN KEY (coach_id) REFERENCES coach (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT program_ibfk_1 FOREIGN KEY (patient_id) REFERENCES patient (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task DROP FOREIGN KEY fk_task_program
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task CHANGE is_completed is_completed TINYINT(1) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX fk_task_program ON task
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_527EDB253EB8070A ON task (program_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task ADD CONSTRAINT fk_task_program FOREIGN KEY (program_id) REFERENCES program (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE prof (id INT AUTO_INCREMENT NOT NULL, prof_id INT NOT NULL, email VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, username VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, password VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, full_name VARCHAR(100) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_general_ci`, image VARCHAR(500) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, gender VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, date DATE NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_general_ci` ENGINE = InnoDB COMMENT = '' 
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE motivation_post DROP FOREIGN KEY FK_B8C828463C105691
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE motivation_post
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE coach CHANGE id id INT AUTO_INCREMENT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY FK_92ED77846B899279
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY FK_92ED77843C105691
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program CHANGE description description TEXT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_92ed77846b899279 ON program
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX patient_id ON program (patient_id)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_92ed77843c105691 ON program
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX coach_id ON program (coach_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT FK_92ED77846B899279 FOREIGN KEY (patient_id) REFERENCES patient (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT FK_92ED77843C105691 FOREIGN KEY (coach_id) REFERENCES coach (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task DROP FOREIGN KEY FK_527EDB253EB8070A
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task CHANGE is_completed is_completed TINYINT(1) DEFAULT 0 NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_527edb253eb8070a ON task
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX fk_task_program ON task (program_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task ADD CONSTRAINT FK_527EDB253EB8070A FOREIGN KEY (program_id) REFERENCES program (id)
        SQL);
    }
}
