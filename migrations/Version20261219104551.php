<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261219104551 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE news_post (id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(255) NOT NULL, title VARCHAR(255) NOT NULL, excerpt VARCHAR(500) DEFAULT NULL, body LONGTEXT NOT NULL, image_url VARCHAR(500) DEFAULT NULL, tag VARCHAR(50) NOT NULL, published TINYINT(1) NOT NULL, published_on DATETIME DEFAULT NULL, created_on DATETIME DEFAULT NULL, updated_on DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_8F579A06989D9B62 (slug), INDEX idx_news_slug (slug), INDEX idx_news_published (published), INDEX idx_news_published_on (published_on), INDEX idx_news_tag (tag), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE news_post');
    }
}
