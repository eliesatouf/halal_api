<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214133827 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE homepage_block (id INT AUTO_INCREMENT NOT NULL, section VARCHAR(20) NOT NULL, title VARCHAR(255) NOT NULL, subtitle VARCHAR(500) DEFAULT NULL, icon VARCHAR(100) DEFAULT NULL, image_url VARCHAR(500) DEFAULT NULL, cta_label VARCHAR(100) DEFAULT NULL, cta_href VARCHAR(255) DEFAULT NULL, cta2_label VARCHAR(100) DEFAULT NULL, cta2_href VARCHAR(255) DEFAULT NULL, sort_order INT NOT NULL, published TINYINT(1) NOT NULL, created_on DATETIME DEFAULT NULL, updated_on DATETIME DEFAULT NULL, INDEX idx_homepage_section (section), INDEX idx_homepage_published (published), INDEX idx_homepage_section_sort (section, sort_order), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE homepage_block');
    }
}
