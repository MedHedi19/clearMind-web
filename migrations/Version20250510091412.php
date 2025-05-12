<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250510091412 extends AbstractMigration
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
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            DROP TABLE coach
        SQL);
    }
}
