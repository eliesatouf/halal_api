<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261121031732 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE directory_entry (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, category VARCHAR(30) NOT NULL, halal_status VARCHAR(30) NOT NULL, address VARCHAR(255) NOT NULL, city VARCHAR(255) NOT NULL, country VARCHAR(100) NOT NULL, phone VARCHAR(50) DEFAULT NULL, email VARCHAR(255) DEFAULT NULL, website VARCHAR(500) DEFAULT NULL, logo_url VARCHAR(500) DEFAULT NULL, image_url VARCHAR(500) DEFAULT NULL, description LONGTEXT DEFAULT NULL, certifier VARCHAR(100) DEFAULT NULL, certificate_number VARCHAR(100) DEFAULT NULL, certificate_expiry DATETIME DEFAULT NULL, facilities JSON DEFAULT NULL, published TINYINT(1) NOT NULL, featured TINYINT(1) NOT NULL, created_on DATETIME DEFAULT NULL, updated_on DATETIME DEFAULT NULL, INDEX idx_directory_category (category), INDEX idx_directory_halal_status (halal_status), INDEX idx_directory_city (city), INDEX idx_directory_published (published), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE directory_entry');
    }
}
