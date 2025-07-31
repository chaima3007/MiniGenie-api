<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250731165643 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        // $this->addSql('ALTER TABLE child ADD points INT NOT NULL');
        $this->addSql('ALTER TABLE work CHANGE activity_id activity_id INT DEFAULT NULL');
        // $this->addSql('ALTER TABLE work ADD CONSTRAINT FK_534E688081C06096 FOREIGN KEY (activity_id) REFERENCES activity (id)');
        // $this->addSql('CREATE INDEX IDX_534E688081C06096 ON work (activity_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE child DROP points');
        $this->addSql('ALTER TABLE work DROP FOREIGN KEY FK_534E688081C06096');
        $this->addSql('DROP INDEX IDX_534E688081C06096 ON work');
        $this->addSql('ALTER TABLE work CHANGE activity_id activity_id INT NOT NULL');
    }
}
