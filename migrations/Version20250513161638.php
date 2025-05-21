<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250513161638 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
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
