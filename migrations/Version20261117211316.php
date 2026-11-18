<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261117211316 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le résumé des commentaires et renomme leur description complète';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE comment ADD small_description VARCHAR(255) DEFAULT NULL, CHANGE content full_description LONGTEXT NOT NULL');
        $this->addSql(
            'UPDATE comment
            SET small_description = LEFT(full_description, 255)
            WHERE small_description IS NULL'
        );
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE comment DROP small_description, CHANGE full_description content LONGTEXT NOT NULL');
    }
}
