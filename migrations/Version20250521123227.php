<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250521123227 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE doctor DROP price
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE patient CHANGE id id INT AUTO_INCREMENT NOT NULL, CHANGE patient_id patient_id VARCHAR(100) NOT NULL, CHANGE mobile_number mobile_number VARCHAR(20) NOT NULL, CHANGE image image VARCHAR(500) DEFAULT NULL, CHANGE description description VARCHAR(200) DEFAULT NULL, CHANGE diagnosis diagnosis VARCHAR(200) DEFAULT NULL, CHANGE treatment treatment VARCHAR(200) DEFAULT NULL, CHANGE doctor doctor VARCHAR(100) DEFAULT NULL, CHANGE specialized specialized VARCHAR(100) DEFAULT NULL, CHANGE date_delete date_delete DATE DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_1ADAD7EB6B899279 ON patient (patient_id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE doctor ADD price DOUBLE PRECISION NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX UNIQ_1ADAD7EB6B899279 ON patient
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE patient CHANGE id id INT NOT NULL, CHANGE patient_id patient_id BIGINT NOT NULL, CHANGE mobile_number mobile_number BIGINT NOT NULL, CHANGE image image VARCHAR(500) NOT NULL, CHANGE description description VARCHAR(200) NOT NULL, CHANGE diagnosis diagnosis VARCHAR(200) NOT NULL, CHANGE treatment treatment VARCHAR(200) NOT NULL, CHANGE doctor doctor VARCHAR(100) NOT NULL, CHANGE specialized specialized VARCHAR(100) NOT NULL, CHANGE date_delete date_delete DATE NOT NULL
        SQL);
    }
}
