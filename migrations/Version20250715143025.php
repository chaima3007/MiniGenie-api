<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250715143025 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE saved_activity (id INT AUTO_INCREMENT NOT NULL, child_id INT DEFAULT NULL, activity_id INT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_C2950E72DD62C21B (child_id), INDEX IDX_C2950E7281C06096 (activity_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE saved_activity ADD CONSTRAINT FK_C2950E72DD62C21B FOREIGN KEY (child_id) REFERENCES child (id)');
        $this->addSql('ALTER TABLE saved_activity ADD CONSTRAINT FK_C2950E7281C06096 FOREIGN KEY (activity_id) REFERENCES activity (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE saved_activity DROP FOREIGN KEY FK_C2950E72DD62C21B');
        $this->addSql('ALTER TABLE saved_activity DROP FOREIGN KEY FK_C2950E7281C06096');
        $this->addSql('DROP TABLE saved_activity');
    }
}
