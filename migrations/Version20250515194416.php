<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250515194416 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE coach (id INT NOT NULL, coach_id VARCHAR(50) NOT NULL, password VARCHAR(100) NOT NULL, full_name VARCHAR(100) NOT NULL, email VARCHAR(100) NOT NULL, gender VARCHAR(100) NOT NULL, mobile_number BIGINT NOT NULL, address VARCHAR(200) NOT NULL, image VARCHAR(500) NOT NULL, date DATE NOT NULL, modify_date DATE NOT NULL, delete_date DATE NOT NULL, status VARCHAR(50) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE program (id INT AUTO_INCREMENT NOT NULL, patient_id INT NOT NULL, coach_id INT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_92ED77846B899279 (patient_id), INDEX IDX_92ED77843C105691 (coach_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE task (id INT AUTO_INCREMENT NOT NULL, program_id INT NOT NULL, description VARCHAR(255) NOT NULL, `order` INT NOT NULL, is_completed TINYINT(1) NOT NULL, INDEX IDX_527EDB253EB8070A (program_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT FK_92ED77846B899279 FOREIGN KEY (patient_id) REFERENCES patient (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT FK_92ED77843C105691 FOREIGN KEY (coach_id) REFERENCES coach (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task ADD CONSTRAINT FK_527EDB253EB8070A FOREIGN KEY (program_id) REFERENCES program (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE admin CHANGE full_name full_name VARCHAR(100) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE appointment CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE date_delete date_delete DATE DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_FE38F844E5B533F9 ON appointment (appointment_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE cours CHANGE titre titre VARCHAR(100) NOT NULL, CHANGE description description LONGTEXT NOT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY FK_92ED77846B899279
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY FK_92ED77843C105691
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task DROP FOREIGN KEY FK_527EDB253EB8070A
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE coach
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE program
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE task
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE admin CHANGE full_name full_name VARCHAR(100) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX UNIQ_FE38F844E5B533F9 ON appointment
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE appointment CHANGE id id INT NOT NULL, CHANGE date_delete date_delete DATE NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE cours CHANGE titre titre VARCHAR(255) NOT NULL, CHANGE description description TEXT NOT NULL
        SQL);
    }
}
