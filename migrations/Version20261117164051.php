<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261117164051 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Convertit les tables en InnoDB et ajoute les relations des formations';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE category ENGINE = InnoDB');
        $this->addSql('ALTER TABLE level ENGINE = InnoDB');
        $this->addSql('ALTER TABLE `user` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE course ENGINE = InnoDB');
        $this->addSql('ALTER TABLE messenger_messages ENGINE = InnoDB');

        $course = $schema->getTable('course');

        if (!$course->hasForeignKey('FK_169E6FB912469DE2')) {
            $this->addSql('ALTER TABLE course ADD CONSTRAINT FK_169E6FB912469DE2
                FOREIGN KEY (category_id) REFERENCES category (id)');
        }

        if (!$course->hasForeignKey('FK_169E6FB95FB14BA7')) {
            $this->addSql('ALTER TABLE course ADD CONSTRAINT FK_169E6FB95FB14BA7
                FOREIGN KEY (level_id) REFERENCES level (id)');
        }

        if (!$course->hasForeignKey('FK_169E6FB9FB08EDF6')) {
            $this->addSql('ALTER TABLE course ADD CONSTRAINT FK_169E6FB9FB08EDF6
                FOREIGN KEY (trainer_id) REFERENCES `user` (id)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(
            'La correction InnoDB doit être conservée.'
        );
    }
}
