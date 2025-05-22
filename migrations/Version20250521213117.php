<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250521213117 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE cours CHANGE video video VARCHAR(255) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE motivation_post CHANGE content content LONGTEXT NOT NULL, CHANGE created_at created_at DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE patient CHANGE id id INT AUTO_INCREMENT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE payment CHANGE id id INT AUTO_INCREMENT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE prof CHANGE date date DATE NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program CHANGE coach_id coach_id INT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT FK_92ED77846B899279 FOREIGN KEY (patient_id) REFERENCES patient (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program ADD CONSTRAINT FK_92ED77843C105691 FOREIGN KEY (coach_id) REFERENCES coach (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_92ED77846B899279 ON program (patient_id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_92ED77843C105691 ON program (coach_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task CHANGE patient_id program_id INT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task ADD CONSTRAINT FK_527EDB253EB8070A FOREIGN KEY (program_id) REFERENCES program (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_527EDB253EB8070A ON task (program_id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE cours CHANGE video video TEXT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE motivation_post CHANGE content content TEXT NOT NULL, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE patient CHANGE id id INT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE payment CHANGE id id INT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE prof CHANGE date date DATE DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY FK_92ED77846B899279
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program DROP FOREIGN KEY FK_92ED77843C105691
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_92ED77846B899279 ON program
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_92ED77843C105691 ON program
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE program CHANGE coach_id coach_id VARCHAR(255) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task DROP FOREIGN KEY FK_527EDB253EB8070A
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_527EDB253EB8070A ON task
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE task CHANGE program_id patient_id INT NOT NULL
        SQL);
    }
}
