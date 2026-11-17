<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261117162805 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée les utilisateurs, catégories, niveaux et formations';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE category (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(191) NOT NULL,
            UNIQUE INDEX UNIQ_64C19C1989D9B62 (slug),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4');

        $this->addSql('CREATE TABLE course (
            id INT AUTO_INCREMENT NOT NULL,
            title VARCHAR(180) NOT NULL,
            slug VARCHAR(191) NOT NULL,
            description LONGTEXT NOT NULL,
            price_in_cents INT NOT NULL,
            duration_minutes INT NOT NULL,
            image_name VARCHAR(255) DEFAULT NULL,
            program_name VARCHAR(255) DEFAULT NULL,
            is_published TINYINT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            category_id INT NOT NULL,
            level_id INT NOT NULL,
            trainer_id INT NOT NULL,
            UNIQUE INDEX UNIQ_169E6FB9989D9B62 (slug),
            INDEX IDX_169E6FB912469DE2 (category_id),
            INDEX IDX_169E6FB95FB14BA7 (level_id),
            INDEX IDX_169E6FB9FB08EDF6 (trainer_id),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4');

        $this->addSql('CREATE TABLE level (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(50) NOT NULL,
            prerequisite LONGTEXT NOT NULL,
            UNIQUE INDEX UNIQ_9AEACC135E237E06 (name),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4');

        $this->addSql('CREATE TABLE `user` (
            id INT AUTO_INCREMENT NOT NULL,
            email VARCHAR(180) NOT NULL,
            roles JSON NOT NULL,
            password VARCHAR(255) NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            image_name VARCHAR(255) DEFAULT NULL,
            biography LONGTEXT DEFAULT NULL,
            is_verified TINYINT NOT NULL,
            is_active TINYINT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4');

        $this->addSql('CREATE TABLE messenger_messages (
            id BIGINT AUTO_INCREMENT NOT NULL,
            body LONGTEXT NOT NULL,
            headers LONGTEXT NOT NULL,
            queue_name VARCHAR(190) NOT NULL,
            created_at DATETIME NOT NULL,
            available_at DATETIME NOT NULL,
            delivered_at DATETIME DEFAULT NULL,
            INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750
                (queue_name, available_at, delivered_at, id),
            PRIMARY KEY (id)
        )');

        $this->addSql('ALTER TABLE course ADD CONSTRAINT FK_169E6FB912469DE2
            FOREIGN KEY (category_id) REFERENCES category (id)');

        $this->addSql('ALTER TABLE course ADD CONSTRAINT FK_169E6FB95FB14BA7
            FOREIGN KEY (level_id) REFERENCES level (id)');

        $this->addSql('ALTER TABLE course ADD CONSTRAINT FK_169E6FB9FB08EDF6
            FOREIGN KEY (trainer_id) REFERENCES `user` (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE course');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE level');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}