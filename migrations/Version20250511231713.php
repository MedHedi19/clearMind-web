<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250511231713 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE adhd_responses (id INT NOT NULL, category VARCHAR(50) NOT NULL, pregnancy_complicated TINYINT(1) NOT NULL, premature_birth TINYINT(1) NOT NULL, birth_complications TINYINT(1) NOT NULL, learning_delay TINYINT(1) NOT NULL, hyperactive TINYINT(1) NOT NULL, sleep_issues TINYINT(1) NOT NULL, family_tensions TINYINT(1) NOT NULL, family_adhd TINYINT(1) NOT NULL, screen_time TINYINT(1) NOT NULL, concentration_issue TINYINT(1) NOT NULL, loses_items TINYINT(1) NOT NULL, impatience TINYINT(1) NOT NULL, impulsive TINYINT(1) NOT NULL, emotional_issues TINYINT(1) NOT NULL, user_id INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE admin (admin_id INT NOT NULL, email VARCHAR(100) NOT NULL, username VARCHAR(100) NOT NULL, password VARCHAR(100) NOT NULL, full_name VARCHAR(100) NOT NULL, image VARCHAR(500) NOT NULL, gender VARCHAR(50) NOT NULL, date DATE NOT NULL, PRIMARY KEY(admin_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE appointment (id INT NOT NULL, appointment_id INT NOT NULL, patient_id BIGINT NOT NULL, name VARCHAR(100) NOT NULL, gender VARCHAR(50) NOT NULL, description VARCHAR(200) NOT NULL, diagnosis VARCHAR(255) NOT NULL, treatment VARCHAR(255) NOT NULL, mobile_number BIGINT NOT NULL, address VARCHAR(500) NOT NULL, date DATE NOT NULL, date_modify DATE NOT NULL, date_delete DATE NOT NULL, status VARCHAR(50) NOT NULL, doctor VARCHAR(50) NOT NULL, specialized VARCHAR(100) NOT NULL, schedule DATE NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE doctor (id INT NOT NULL, doctor_id VARCHAR(50) NOT NULL, password VARCHAR(100) NOT NULL, full_name VARCHAR(100) NOT NULL, email VARCHAR(100) NOT NULL, gender VARCHAR(100) NOT NULL, mobile_number BIGINT NOT NULL, specialized VARCHAR(100) NOT NULL, address VARCHAR(200) NOT NULL, image VARCHAR(500) NOT NULL, date DATE NOT NULL, modify_date DATE NOT NULL, delete_date DATE NOT NULL, status VARCHAR(50) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE patient (id INT NOT NULL, patient_id BIGINT NOT NULL, password VARCHAR(100) NOT NULL, full_name VARCHAR(100) NOT NULL, gender VARCHAR(100) NOT NULL, mobile_number BIGINT NOT NULL, address VARCHAR(200) NOT NULL, image VARCHAR(500) NOT NULL, description VARCHAR(200) NOT NULL, diagnosis VARCHAR(200) NOT NULL, treatment VARCHAR(200) NOT NULL, doctor VARCHAR(100) NOT NULL, specialized VARCHAR(100) NOT NULL, date DATE NOT NULL, date_modify DATE NOT NULL, date_delete DATE NOT NULL, status VARCHAR(100) NOT NULL, first_time VARCHAR(50) NOT NULL, status_pay VARCHAR(255) NOT NULL, price VARCHAR(100) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE payment (id INT NOT NULL, patient_id INT NOT NULL, doctor VARCHAR(250) NOT NULL, total_days DOUBLE PRECISION NOT NULL, total_price DOUBLE PRECISION NOT NULL, date DATE NOT NULL, date_checkout DATE NOT NULL, date_pay DATE NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', available_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', delivered_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            DROP TABLE adhd_responses
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE admin
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE appointment
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE doctor
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE patient
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE payment
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE messenger_messages
        SQL);
    }
}
