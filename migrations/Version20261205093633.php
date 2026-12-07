<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205093633 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE inquiry_status_history (id INT AUTO_INCREMENT NOT NULL, inquiry_id INT NOT NULL, changed_by_id BINARY(16) DEFAULT NULL COMMENT \'(DC2Type:uuid)\', field VARCHAR(30) NOT NULL, from_value VARCHAR(50) DEFAULT NULL, to_value VARCHAR(50) DEFAULT NULL, changed_on DATETIME NOT NULL, INDEX IDX_91090027828AD0A0 (changed_by_id), INDEX idx_history_inquiry (inquiry_id), INDEX idx_history_changed_on (changed_on), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE inquiry_status_history ADD CONSTRAINT FK_91090027A7AD6D71 FOREIGN KEY (inquiry_id) REFERENCES inquiry (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE inquiry_status_history ADD CONSTRAINT FK_91090027828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES `user` (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inquiry_status_history DROP FOREIGN KEY FK_91090027A7AD6D71');
        $this->addSql('ALTER TABLE inquiry_status_history DROP FOREIGN KEY FK_91090027828AD0A0');
        $this->addSql('DROP TABLE inquiry_status_history');
    }
}
